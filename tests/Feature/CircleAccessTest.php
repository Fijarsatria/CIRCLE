<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CircleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_social_page_renders_its_own_blade_view(): void
    {
        foreach (['/' => 'map', '/discover' => 'map', '/moments' => 'moments'] as $url => $view) {
            $this->get($url)->assertOk()->assertViewIs('pages.'.$view);
        }

        $this->actingAs($this->user());
        foreach (['map', 'circles', 'chat', 'profile', 'friends', 'places'] as $page) {
            $this->get('/'.$page)->assertOk()->assertViewIs('pages.'.$page);
        }
    }

    public function test_optional_text_fields_can_be_left_empty(): void
    {
        $user = $this->user();
        $this->actingAs($user)->postJson('/api/circles', ['name' => 'Minimal circle', 'description' => null])->assertOk();
        $this->patchJson('/api/profile', ['name' => $user->name, 'bio' => null, 'visibility' => 'private'])->assertOk();
        $this->postJson('/api/places', ['name' => 'Meeting point', 'note' => null, 'latitude' => -6.97, 'longitude' => 107.63])->assertOk();
        $this->assertDatabaseHas('places', ['name' => 'Meeting point', 'note' => '']);
    }

    private function user(array $extra = []): User
    {
        return User::factory()->create($extra);
    }

    private function circle(User $owner, User ...$members): int
    {
        $id = DB::table('circles')->insertGetId(['owner_id' => $owner->id, 'name' => 'Test circle', 'created_at' => now(), 'updated_at' => now()]);
        foreach ([$owner, ...$members] as $u) {
            DB::table('circle_members')->insert(['circle_id' => $id, 'user_id' => $u->id, 'state' => 'accepted', 'created_at' => now(), 'updated_at' => now()]);
        }

        return $id;
    }

    private function moment(User $owner, string $audience = 'friends', ?int $circle = null): int
    {
        return DB::table('moments')->insertGetId(['user_id' => $owner->id, 'caption' => 'Private caption', 'image_path' => 'demo/coffee.svg', 'audience' => $audience, 'circle_id' => $circle, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function friendship(User $a, User $b): void
    {
        DB::table('friendships')->insert(['sender_id' => $a->id, 'receiver_id' => $b->id, 'state' => 'accepted', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_guest_sees_only_public_content_and_cannot_open_private_media(): void
    {
        $u = $this->user(['visibility' => 'public']);
        $private = $this->moment($u);
        $public = $this->moment($u, 'public');
        $this->getJson('/api/moments')->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $public);
        $this->get('/media/'.$private)->assertNotFound();
        $this->postJson('/api/circles', ['name' => 'Unauthorized'])->assertUnauthorized();
    }

    public function test_user_cannot_open_admin_or_act_on_other_circle(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $c = $this->circle($owner);
        $this->actingAs($other)->get('/admin')->assertForbidden();
        $this->postJson('/api/circles/'.$c.'/invite', ['email' => $owner->email])->assertForbidden();
    }

    public function test_admin_has_no_automatic_access_to_private_moments_locations_or_chat(): void
    {
        $admin = $this->user(['role' => 'admin']);
        $u = $this->user();
        $m = $this->moment($u);
        $this->actingAs($admin)->getJson('/api/moments')->assertJsonCount(0);
        $this->get('/media/'.$m)->assertNotFound();
        $this->getJson('/api/messages/'.$u->id)->assertForbidden();
        $this->getJson('/api/locations')->assertExactJson([]);
    }

    public function test_accepting_invite_does_not_share_location(): void
    {
        $owner = $this->user();
        $u = $this->user();
        $c = $this->circle($owner);
        DB::table('circle_members')->insert(['circle_id' => $c, 'user_id' => $u->id, 'state' => 'invited', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($u)->postJson('/api/circles/'.$c.'/respond', ['accept' => true])->assertOk();
        $this->assertDatabaseHas('circle_members', ['circle_id' => $c, 'user_id' => $u->id, 'state' => 'accepted']);
        $this->assertDatabaseCount('location_shares', 0);
    }

    public function test_location_is_scoped_to_circle_and_removed_when_paused(): void
    {
        $owner = $this->user();
        $member = $this->user();
        $stranger = $this->user();
        $c = $this->circle($owner, $member);
        $this->actingAs($owner)->postJson('/api/location/start', ['circle_id' => $c, 'minutes' => 15])->assertOk();
        $this->postJson('/api/location/update', ['latitude' => -6.97, 'longitude' => 107.63, 'accuracy' => 20])->assertOk();
        $this->actingAs($member)->getJson('/api/locations')->assertJsonCount(1);
        $this->actingAs($stranger)->getJson('/api/locations')->assertExactJson([]);
        $this->actingAs($owner)->postJson('/api/location/stop')->assertOk();
        $this->actingAs($member)->getJson('/api/locations')->assertExactJson([]);
    }

    public function test_expired_stale_and_inaccurate_locations_are_hidden(): void
    {
        $a = $this->user();
        $b = $this->user();
        $c = $this->circle($a, $b);
        DB::table('location_shares')->insert(['user_id' => $a->id, 'circle_id' => $c, 'state' => 'active', 'latitude' => -6.97, 'longitude' => 107.63, 'accuracy' => 30, 'observed_at' => now()->subMinutes(3), 'expires_at' => now()->addMinutes(5), 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($b)->getJson('/api/locations')->assertExactJson([]);
        DB::table('location_shares')->update(['observed_at' => now(), 'accuracy' => 300]);
        $this->getJson('/api/locations')->assertExactJson([]);
        DB::table('location_shares')->update(['accuracy' => 20, 'expires_at' => now()->subSecond()]);
        $this->getJson('/api/locations')->assertExactJson([]);
    }

    public function test_live_sharing_is_scoped_and_can_resume_until_revoked(): void
    {
        $owner = $this->user();
        $member = $this->user();
        $otherMember = $this->user();
        $firstCircle = $this->circle($owner, $member);
        $otherCircle = $this->circle($owner, $otherMember);
        $token = $this->actingAs($owner)
            ->postJson('/api/location/start', ['mode' => 'live', 'circle_id' => $firstCircle])
            ->assertOk()->json('live_token');
        $this->postJson('/api/location/start', ['mode' => 'live', 'circle_id' => $otherCircle])->assertOk();
        $position = ['live_token' => $token, 'latitude' => -6.97, 'longitude' => 107.63, 'accuracy' => 20];

        $this->postJson('/api/location/update', $position)->assertOk();
        $this->actingAs($member)->getJson('/api/locations')->assertJsonCount(1);
        $this->actingAs($otherMember)->getJson('/api/locations')->assertExactJson([]);

        $this->travel(9)->hours();
        $this->actingAs($member)->getJson('/api/locations')->assertExactJson([]);
        $this->actingAs($owner)->postJson('/api/location/update', $position)->assertOk();
        $this->actingAs($member)->getJson('/api/locations')->assertJsonCount(1);

        $this->actingAs($owner)->postJson('/api/location/stop', ['live_token' => $token])->assertOk();
        $this->postJson('/api/location/update', $position)->assertConflict();
        $this->actingAs($member)->getJson('/api/locations')->assertExactJson([]);
    }

    public function test_circle_fragment_returns_only_the_list_and_available_choices(): void
    {
        $user = $this->user();
        $this->actingAs($user)->postJson('/api/circles', ['name' => 'Teman Sepulang'])->assertOk();
        $this->get('/circles?fragment=1')->assertOk()
            ->assertSee('id="circle-list"', false)
            ->assertSee('id="circle-choices"', false)
            ->assertSee('Teman Sepulang')
            ->assertDontSee('<!doctype html>', false);
    }

    public function test_leaving_circle_revokes_content_and_location(): void
    {
        $a = $this->user();
        $b = $this->user();
        $c = $this->circle($a, $b);
        $m = $this->moment($a, 'circle', $c);
        $this->actingAs($b)->getJson('/api/moments')->assertJsonCount(1);
        $this->postJson('/api/circles/'.$c.'/leave')->assertOk();
        $this->getJson('/api/moments')->assertExactJson([]);
        $this->get('/media/'.$m)->assertNotFound();
    }

    public function test_chat_requires_approved_friend_and_block_revokes_access(): void
    {
        $a = $this->user();
        $b = $this->user();
        $this->actingAs($a)->postJson('/api/messages/'.$b->id, ['body' => 'Hello'])->assertForbidden();
        $this->friendship($a, $b);
        $this->postJson('/api/messages/'.$b->id, ['body' => 'Hello'])->assertOk();
        $this->assertDatabaseHas('messages', ['body' => 'Hello', 'sender_id' => $a->id, 'receiver_id' => $b->id]);
        $this->actingAs($b)->getJson('/api/messages/'.$a->id)->assertJsonPath('0.body', 'Hello');
        $this->postJson('/api/block/'.$a->id)->assertOk();
        $this->getJson('/api/messages/'.$a->id)->assertForbidden();
    }

    public function test_registration_cannot_promote_itself_to_admin(): void
    {
        $this->post('/register', ['name' => 'New User', 'email' => 'new@circle.test', 'password' => 'SecureDemo!123', 'password_confirmation' => 'SecureDemo!123', 'role' => 'admin', 'status' => 'active'])->assertRedirect('/map');
        $this->assertDatabaseHas('users', ['email' => 'new@circle.test', 'role' => 'user', 'visibility' => 'private']);
    }

    public function test_uploaded_photo_is_persisted_behind_authorized_route(): void
    {
        Storage::fake('local');
        $u = $this->user();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j7xkAAAAASUVORK5CYII=');
        $file = UploadedFile::fake()->createWithContent('moment.png', $png);
        $this->actingAs($u)->postJson('/api/moments', ['caption' => 'A real upload test', 'audience' => 'self', 'photo' => $file])->assertOk();
        $m = DB::table('moments')->first();
        Storage::disk('local')->assertExists($m->image_path);
        $this->get('/media/'.$m->id)->assertOk();
        $this->assertGuestAfterLogout();
        $this->get('/media/'.$m->id)->assertNotFound();
    }

    private function assertGuestAfterLogout(): void
    {
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_admin_moderation_hides_reported_moment_and_writes_audit(): void
    {
        $a = $this->user(['role' => 'admin']);
        $u = $this->user(['visibility' => 'public']);
        $m = $this->moment($u, 'public');
        $id = DB::table('reports')->insertGetId(['reporter_id' => $u->id, 'moment_id' => $m, 'reason' => 'Testing report', 'state' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($a)->post('/admin/reports/'.$id, ['action' => 'hide', 'reason' => 'Confirmed unsuitable content'])->assertRedirect();
        $this->assertDatabaseHas('moments', ['id' => $m, 'status' => 'hidden']);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $a->id, 'action' => 'report.hide', 'target_id' => $id]);
    }

    public function test_logout_revokes_all_location_sessions(): void
    {
        $u = $this->user();
        $c = $this->circle($u);
        $this->actingAs($u)->postJson('/api/location/start', ['circle_id' => $c, 'minutes' => 60])->assertOk();
        $this->post('/logout')->assertRedirect('/');
        $this->assertDatabaseHas('location_shares', ['user_id' => $u->id, 'state' => 'paused', 'latitude' => null]);
    }
}
