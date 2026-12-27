<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MomentMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_private_video_can_seek_and_only_the_moment_audience_can_read_it(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $user = User::factory()->create();
        $bytes = hex2bin('00000018667479706d703432000000006d70343269736f6d').str_repeat("\0", 32);
        $video = UploadedFile::fake()->createWithContent('momen.mp4', $bytes)->mimeType('video/mp4');
        $id = $this->actingAs($owner)->postJson('/api/moments', [
            'latitude' => -6.91, 'longitude' => 107.61, 'accuracy' => 10, 'located_at' => now()->getTimestampMs(),
            'media' => $video, 'caption' => 'Video uji', 'audience' => 'self',
        ])->assertOk()->json('id');

        $this->assertDatabaseHas('moments', ['id' => $id, 'media_type' => 'video']);
        $this->withHeader('Range', 'bytes=0-7')->get("/media/{$id}")
            ->assertStatus(206)->assertHeader('Content-Range', 'bytes 0-7/'.strlen($bytes));
        $this->actingAs($user)->get("/media/{$id}")->assertNotFound();
    }

    public function test_comments_use_the_moment_audience_and_notify_the_author(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $outsider = User::factory()->create();
        $id = $this->moment($owner, 'friends');
        DB::table('friendships')->insert(['sender_id' => $owner->id, 'receiver_id' => $friend->id, 'state' => 'accepted']);
        $path = "/api/moments/{$id}/comments";

        $this->getJson($path)->assertNotFound();
        $this->actingAs($outsider)->postJson($path, ['body' => 'Komentar akun luar'])->assertNotFound();
        $this->actingAs($friend)->postJson($path, ['body' => 'Seru!'])->assertCreated();
        $comment = $this->getJson($path)->assertJsonPath('items.0.can_delete', true)->json('items.0.id');
        $this->actingAs($owner)->getJson($path)->assertJsonPath('items.0.body', 'Seru!')->assertJsonPath('items.0.can_delete', false);
        $this->getJson('/api/notifications')->assertJsonPath('items.0.title', 'Komentar baru');
        $this->deleteJson("{$path}/{$comment}")->assertNotFound();
        $this->actingAs($friend)->deleteJson("{$path}/{$comment}")->assertOk();
        $this->getJson($path)->assertJsonCount(0, 'items');
    }

    public function test_avatar_access_and_badges_follow_approved_circle_membership(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $member = User::factory()->create(['visibility' => 'public']);
        $stranger = User::factory()->create();
        $group = DB::table('circles')->insertGetId(['owner_id' => $owner->id, 'name' => 'Circle Kampus', 'accent' => 'teal']);
        DB::table('circle_members')->insert([
            ['user_id' => $owner->id, 'circle_id' => $group, 'state' => 'accepted'],
            ['user_id' => $member->id, 'circle_id' => $group, 'state' => 'accepted'],
        ]);
        $moment = $this->moment($member, 'public');
        Storage::disk('local')->put('avatars/profile.jpg', 'fixture');
        $owner->forceFill(['avatar_path' => 'avatars/profile.jpg'])->save();

        $this->getJson('/api/moments')->assertJsonPath('0.circle_badge', null);
        $this->actingAs($stranger)->get("/avatar/{$owner->id}")->assertNotFound();
        $this->actingAs($member)->get("/avatar/{$owner->id}")->assertOk();
        $this->patchJson("/api/circles/{$group}/badge", ['accent' => 'coral'])->assertForbidden();
        $this->actingAs($owner)->patchJson("/api/circles/{$group}/badge", ['accent' => 'coral'])->assertOk();
        $this->getJson('/api/moments')->assertJsonPath('0.id', $moment)
            ->assertJsonPath('0.circle_badge.name', 'Circle Kampus')->assertJsonPath('0.circle_badge.accent', 'coral');
        $this->postJson("/api/block/{$member->id}")->assertOk();
        $this->actingAs($member)->get("/avatar/{$owner->id}")->assertNotFound();
    }

    private function moment(User $user, string $audience): int
    {
        return DB::table('moments')->insertGetId([
            'user_id' => $user->id, 'caption' => 'Momen uji', 'audience' => $audience,
            'image_path' => 'demo/garden.svg', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
