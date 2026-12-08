<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SocialProfilesTest extends TestCase
{
    use RefreshDatabase;

    public function test_following_preserves_moment_audiences_and_blocking_clears_both_directions(): void
    {
        $viewer = User::factory()->create(['visibility' => 'public']);
        $author = User::factory()->create(['visibility' => 'public']);
        $other = User::factory()->create(['visibility' => 'public']);
        $private = User::factory()->create();
        $public = $this->moment($author, 'public');
        $friends = $this->moment($author, 'friends');
        $secret = $this->moment($author, 'self');
        $anotherPublic = $this->moment($other, 'public');
        $this->moment($private, 'public');

        $this->get('/moments?feed=following')->assertViewHas('feed', 'public')
            ->assertViewHas('moments', fn ($rows) => $rows->pluck('id')->sort()->values()->all() === [$public, $anotherPublic]);
        $this->actingAs($viewer)->putJson("/api/follows/{$private->id}")->assertNotFound();
        $this->putJson("/api/follows/{$viewer->id}")->assertNotFound();
        $this->putJson("/api/follows/{$author->id}")->assertOk()->assertJsonPath('following', true);
        $this->putJson("/api/follows/{$author->id}")->assertOk();
        $this->assertDatabaseCount('follows', 1);
        $this->get('/moments?feed=following&moment='.$secret)
            ->assertViewHas('moments', fn ($rows) => $rows->pluck('id')->all() === [$public] && $rows->first()->is_following);
        $this->get("/media/{$friends}")->assertNotFound();

        DB::table('friendships')->insert(['sender_id' => $author->id, 'receiver_id' => $viewer->id, 'state' => 'accepted']);
        $this->get('/moments?feed=following')
            ->assertViewHas('moments', fn ($rows) => $rows->pluck('id')->sort()->values()->all() === [$public, $friends]);
        $this->get('/moments?feed=public')
            ->assertViewHas('moments', fn ($rows) => $rows->pluck('id')->sort()->values()->all() === [$public, $anotherPublic]);

        $this->deleteJson("/api/follows/{$author->id}")->assertOk()->assertJsonPath('following', false);
        $this->get('/moments?feed=following')->assertViewHas('moments', fn ($rows) => $rows->isEmpty());
        $this->putJson("/api/follows/{$author->id}")->assertOk();
        $this->actingAs($author)->putJson("/api/follows/{$viewer->id}")->assertOk();
        $this->actingAs($other)->putJson("/api/follows/{$viewer->id}")->assertOk();
        $this->actingAs($viewer)->postJson("/api/block/{$author->id}")->assertOk();
        $this->assertDatabaseCount('follows', 1);
        $this->assertDatabaseHas('follows', ['follower_id' => $other->id, 'followed_id' => $viewer->id]);
        $this->putJson("/api/follows/{$author->id}")->assertNotFound();
        $this->get('/moments?feed=public')
            ->assertViewHas('moments', fn ($rows) => $rows->pluck('id')->all() === [$anotherPublic]);
    }

    public function test_only_the_circle_owner_changes_its_photo_and_only_accepted_members_see_it(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $invitee = User::factory()->create();
        $circle = DB::table('circles')->insertGetId(['name' => 'Ruang privat', 'owner_id' => $owner->id]);
        DB::table('circle_members')->insert([
            ['circle_id' => $circle, 'user_id' => $owner->id, 'state' => 'accepted'],
            ['circle_id' => $circle, 'user_id' => $member->id, 'state' => 'accepted'],
            ['circle_id' => $circle, 'user_id' => $invitee->id, 'state' => 'invited'],
        ]);
        $endpoint = "/api/circles/{$circle}/photo";
        $photo = "/circles/{$circle}/photo";
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j7xkAAAAASUVORK5CYII=');
        $upload = fn () => ['photo' => UploadedFile::fake()->createWithContent('foto.png', $png)];

        $this->actingAs($member)->postJson($endpoint, $upload())->assertForbidden();
        $this->actingAs($owner)->postJson($endpoint, ['photo' => UploadedFile::fake()->createWithContent('foto.svg', '<svg/>')])
            ->assertUnprocessable();
        $this->postJson($endpoint, $upload())->assertOk();
        $firstPath = DB::table('circles')->where('id', $circle)->value('photo_path');
        Storage::disk('local')->assertExists($firstPath);
        $this->actingAs($invitee)->get($photo)->assertNotFound();
        $this->actingAs($member)->get($photo)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->deleteJson($endpoint)->assertForbidden();

        $this->actingAs($owner)->postJson($endpoint, $upload())->assertOk();
        Storage::disk('local')->assertMissing($firstPath);
        $updatedPath = DB::table('circles')->where('id', $circle)->value('photo_path');
        $this->deleteJson($endpoint)->assertOk();
        Storage::disk('local')->assertMissing($updatedPath);
        $this->get($photo)->assertNotFound();
    }

    private function moment(User $author, string $audience): int
    {
        return DB::table('moments')->insertGetId([
            'user_id' => $author->id,
            'caption' => 'Momen uji',
            'audience' => $audience,
            'image_path' => 'demo/garden.svg',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
