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

    public function test_only_the_owner_can_open_a_saved_place_on_the_map(): void
    {
        $owner = $this->user();
        $this->actingAs($owner)->postJson('/api/places', [
            'name' => 'Titik temu privat', 'latitude' => -6.97, 'longitude' => 107.63,
        ])->assertOk();
        $place = DB::table('places')->where('user_id', $owner->id)->value('id');

        $this->get('/map?place='.$place)->assertOk()
            ->assertViewHas('savedPlace', fn ($pin) => $pin->name === 'Titik temu privat')
            ->assertSee('map-saved-place');
        $this->actingAs($this->user())->get('/map?place='.$place)->assertNotFound();
    }

    public function test_a_moment_only_uses_a_circle_for_the_circle_audience(): void
    {
        Storage::fake('local');
        $owner = $this->user(['visibility' => 'public']);
        $circle = $this->circle($owner);
        $otherCircle = $this->circle($this->user());
        $this->actingAs($owner);
        $moment = ['latitude' => -6.91, 'longitude' => 107.61, 'accuracy' => 10, 'located_at' => now()->getTimestampMs(), 'caption' => 'Momen uji audiens', 'photo' => $this->fakeMomentPhoto()];

        $this->postJson('/api/moments', [...$moment, 'audience' => 'public', 'circle_id' => 'old-value'])
            ->assertOk();
        $this->assertDatabaseHas('moments', ['caption' => $moment['caption'], 'audience' => 'public', 'circle_id' => null]);
        $this->postJson('/api/moments', [...$moment, 'audience' => 'circle'])
            ->assertUnprocessable()->assertJsonValidationErrors('circle_id');
        $this->postJson('/api/moments', [...$moment, 'audience' => 'circle', 'circle_id' => $otherCircle])
            ->assertForbidden();
        $this->postJson('/api/moments', [...$moment, 'audience' => 'circle', 'circle_id' => $circle])
            ->assertOk();
        $this->assertDatabaseHas('moments', ['caption' => $moment['caption'], 'audience' => 'circle', 'circle_id' => $circle]);
    }

    public function test_moment_map_tag_is_bound_to_the_author_expiry_and_gps(): void
    {
        Storage::fake('local');
        config(['circle.ors_key' => 'test-token']);
        \Illuminate\Support\Facades\Http::fake(['api.heigit.org/*' => [
            'features' => [[
                'properties' => ['name' => 'Jaya Sentosa'],
                'geometry' => ['type' => 'Point', 'coordinates' => [107.61, -6.91]],
            ]],
        ]]);
        $author = $this->user();
        $this->actingAs($author);
        $tag = $this->postJson('/api/map/search', ['q' => 'Jaya Sentosa', 'for_moment' => true])
            ->assertOk()->json('0.tag');
        $this->assertNotEmpty($tag);
        $post = ['latitude' => -6.9102, 'longitude' => 107.61, 'accuracy' => 10, 'located_at' => now()->getTimestampMs(),
            'caption' => 'Istirahat', 'audience' => 'friends', 'photo' => $this->fakeMomentPhoto(), 'map_tag' => $tag];
        $this->postJson('/api/moments', [...$post, 'latitude' => -6.95])->assertJsonValidationErrors('map_tag');
        $this->postJson('/api/moments', [...$post, 'map_tag' => 'invalid'])->assertJsonValidationErrors('map_tag');
        $this->actingAs($this->user())->postJson('/api/moments', $post)->assertJsonValidationErrors('map_tag');
        $this->actingAs($author)->postJson('/api/moments', $post)->assertOk();
        $this->assertDatabaseHas('moments', ['place_name' => 'Jaya Sentosa', 'latitude' => -6.91, 'audience' => 'friends']);
        $this->get('/map')->assertSee('>Anda</span>', false)->assertDontSee('data-until=', false);
        $this->getJson('/api/moments')->assertJsonPath('0.is_mine', true)->assertJsonPath('0.audience_label', 'Teman');
        $this->travel(61)->minutes();
        $this->postJson('/api/moments', [...$post, 'located_at' => now()->getTimestampMs()])->assertJsonValidationErrors('map_tag');
    }

    private function user(array $extra = []): User
    {
        return User::factory()->create($extra);
    }

    private function fakeMomentPhoto(): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j7xkAAAAASUVORK5CYII=');

        return UploadedFile::fake()->createWithContent('moment.png', $png);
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

    public function test_map_keeps_public_pins_out_of_the_personal_story_strip(): void
    {
        $viewer = $this->user();
        $friend = $this->user();
        $this->friendship($viewer, $friend);
        $this->moment($friend);
        $latest = $this->moment($friend);
        $stranger = $this->user(['visibility' => 'public']);
        for ($i = 0; $i < 31; $i++) {
            $public = $this->moment($stranger, 'public');
        }
        DB::table('moments')->update(['latitude' => -6.91, 'longitude' => 107.61]);

        $this->get('/')->assertOk()->assertDontSee('data-action="focus-moment"', false);
        $page = $this->actingAs($viewer)->get('/map')->assertOk();
        $page->assertSee('id="pin-card-'.$public.'"', false)
            ->assertSee('data-action="focus-moment" data-id="'.$latest.'"', false)
            ->assertDontSee('data-peer="'.$stranger->id.'"', false);
        $this->assertSame(1, substr_count($page->getContent(), 'data-action="focus-moment"'));
    }

    public function test_direct_link_can_add_an_older_moment_but_cannot_bypass_access_or_tab_filters(): void
    {
        $this->freezeTime();
        $viewer = $this->user();
        $author = $this->user(['visibility' => 'public']);
        $this->friendship($viewer, $author);
        $older = $this->moment($author);
        $private = $this->moment($author, 'self');

        // Semua dibuat pada detik yang sama. ID menjadi penentu urutan.
        for ($i = 0; $i < 30; $i++) {
            $newest = $this->moment($author, 'public');
        }

        $this->actingAs($viewer);
        $this->get('/moments')->assertOk()
            ->assertViewHas('moments', fn ($rows) => $rows->count() === 30 && $rows->first()->id === $newest);
        $this->get('/moments?moment='.$older)->assertOk()
            ->assertViewHas('moments', fn ($rows) => $rows->count() === 31 && $rows->first()->id === $older);
        $this->get('/moments?moment='.$private)->assertOk()
            ->assertViewHas('moments', fn ($rows) => ! $rows->contains('id', $private));
        $this->get('/moments?feed=public&moment='.$older)->assertOk()
            ->assertViewHas('moments', fn ($rows) => ! $rows->contains('id', $older));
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
        $file = $this->fakeMomentPhoto();
        $this->actingAs($u)->postJson('/api/moments', ['latitude' => -6.91, 'longitude' => 107.61, 'accuracy' => 10, 'located_at' => now()->getTimestampMs(), 'caption' => 'A real upload test', 'audience' => 'self', 'photo' => $file])->assertOk();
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

    public function test_admin_can_edit_and_remove_user_access_without_deleting_the_record(): void
    {
        $admin = $this->user(['role' => 'admin']);
        $person = $this->user();
        $route = '/admin/users/'.$person->id;
        $changes = ['name' => 'Profil diperbarui', 'bio' => 'Bio baru', 'reason' => 'Koreksi data profil'];
        $this->actingAs($person)->patchJson($route, $changes)->assertForbidden();
        $this->actingAs($admin)->patch($route, $changes)->assertRedirect('/admin#users');
        $this->assertDatabaseHas('users', ['id' => $person->id, 'name' => $changes['name'], 'bio' => $changes['bio']]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.edit', 'target_id' => $person->id]);
        $this->post($route, ['status' => 'deleted', 'reason' => 'Hapus akses akun uji'])
            ->assertRedirect('/admin#users');
        $this->assertDatabaseHas('users', ['id' => $person->id, 'status' => 'deleted']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.deleted', 'target_id' => $person->id]);
        $this->actingAs($person->fresh())->get('/map')->assertRedirect('/account-status');
        $this->getJson('/api/locations')->assertForbidden();
        $this->get('/account-status')->assertOk()->assertSee('Hapus akses akun uji');
    }

    public function test_admin_can_hide_public_moments_directly_and_private_moments_remain_scoped(): void
    {
        $admin = $this->user(['role' => 'admin']);
        $author = $this->user(['visibility' => 'public']);
        $public = $this->moment($author, 'public');
        $private = $this->moment($author, 'self');
        $data = ['reason' => 'Alasan tindakan admin'];
        $this->actingAs($author)->postJson('/admin/moments/'.$public.'/hide', $data)->assertForbidden();
        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee('data-admin-moment="'.$public.'"', false)
            ->assertDontSee('data-admin-moment="'.$private.'"', false);
        $this->post('/admin/moments/'.$private.'/hide', $data)->assertNotFound();
        $this->post('/admin/moments/'.$public.'/hide', $data)->assertRedirect('/admin#public-moments');
        $this->assertDatabaseHas('moments', ['id' => $public, 'status' => 'hidden']);
        $this->assertDatabaseHas('moments', ['id' => $private, 'status' => 'published']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'moment.hide', 'target_id' => $public]);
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
