<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SharedSpacesTest extends TestCase
{
    use RefreshDatabase;

    private function circle(User $owner, array $members): int
    {
        $circle = DB::table('circles')->insertGetId(['name' => 'Keluarga', 'owner_id' => $owner->id]);
        foreach ([$owner, ...$members] as $member) {
            DB::table('circle_members')->insert(['circle_id' => $circle, 'user_id' => $member->id, 'state' => 'accepted']);
        }

        return $circle;
    }

    public function test_live_can_target_individual_friends_and_change_audience(): void
    {
        [$owner,$peer,$other] = User::factory()->count(3)->create()->all();
        DB::table('friendships')->insert(['sender_id' => $peer->id, 'receiver_id' => $owner->id, 'state' => 'accepted']);
        $this->actingAs($owner)->postJson('/api/location/start', ['mode' => 'live', 'friend_ids' => [$other->id]])->assertForbidden();
        $direct = ['mode' => 'live', 'friend_ids' => [$peer->id]];
        $token = $this->postJson('/api/location/start', $direct)->assertOk()->json('live_token');
        $fix = ['latitude' => -6.9, 'longitude' => 107.6, 'accuracy' => 10, 'captured_at' => now()->getTimestampMs()];
        $this->postJson('/api/location/update', $fix + ['live_token' => $token])->assertOk();
        $this->actingAs($peer)->getJson('/api/locations')->assertJsonCount(1)->assertJsonPath('0.circle_id', null)->assertJsonMissingPath('0.friend_id')->assertJsonMissingPath('0.live_token');
        $this->actingAs($other)->getJson('/api/locations')->assertJsonCount(0);
        $circle = $this->circle($owner, [$other]);
        $next = $this->actingAs($owner)->postJson('/api/location/start', $direct + ['circle_ids' => [$circle]])->assertOk()->json('live_token');
        $this->postJson('/api/location/update', $fix + ['live_token' => $token])->assertStatus(409);
        $this->postJson('/api/location/update', $fix + ['live_token' => $next])->assertOk();
        $this->actingAs($other)->getJson('/api/locations')->assertJsonCount(1);
        $this->actingAs($peer)->getJson('/api/locations')->assertJsonCount(1);
        $this->actingAs($owner)->postJson('/api/location/stop', ['live_token' => $next])->assertOk();
        $this->actingAs($peer)->getJson('/api/locations')->assertJsonCount(0);
        $this->actingAs($other)->getJson('/api/locations')->assertJsonCount(0);
    }

    public function test_group_chat_attachments_replies_blocks_and_membership(): void
    {
        Storage::fake('local');
        [$owner,$peer,$stranger] = User::factory()->count(3)->create()->all();
        $room = '/api/rooms/c'.$this->circle($owner, [$peer]);
        $this->actingAs($stranger)->getJson($room)->assertForbidden();
        $this->postJson($room, ['body' => 'Pesan'])->assertForbidden();
        $photo = UploadedFile::fake()->createWithContent('contoh.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j7xkAAAAASUVORK5CYII='));
        $this->actingAs($owner)->postJson($room, ['body' => 'Sampai di taman', 'photo' => $photo])->assertOk();
        $item = $this->actingAs($peer)->getJson($room)->assertOk()->json('messages.0');
        $this->get($item['image'])->assertOk();
        $this->postJson($room, ['body' => 'Oke', 'reply_to' => $item['id']])->assertOk();
        $this->getJson($room)->assertJsonPath('messages.1.quote', 'Sampai di taman');
        $this->actingAs($stranger)->get($item['image'])->assertForbidden();
        DB::table('blocks')->insert(['user_id' => $peer->id, 'blocked_id' => $owner->id]);
        $this->actingAs($peer)->getJson($room)->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.quote', null);
        $this->get($item['image'])->assertNotFound();
    }

    public function test_circle_limit_and_larger_community_have_independent_rooms(): void
    {
        $people = User::factory()->count(11)->create();
        $owner = $people->first();
        $last = $people->last();
        $circle = $this->circle($owner, $people->slice(1, 9)->all());
        $this->actingAs($owner)->postJson("/api/circles/$circle/invite", ['email' => $last->email])->assertStatus(422);
        $id = $this->postJson('/api/communities', ['name' => 'Pesepeda Bandung', 'description' => 'Jadwal bersepeda bersama'])->assertOk()->json('id');
        $room = "/api/rooms/g$id";
        $this->postJson($room, ['body' => 'Selamat datang'])->assertOk();
        $this->actingAs($last)->getJson($room)->assertForbidden();
        foreach ($people->skip(1) as $person) {
            $this->actingAs($person)->postJson("/api/communities/$id/membership")->assertOk();
        }
        $this->assertDatabaseCount('community_members', 11);
        $this->getJson($room)->assertJsonPath('messages.0.body', 'Selamat datang');
        $this->getJson("/api/rooms/c$circle")->assertForbidden();
        $this->deleteJson("/api/communities/$id/membership")->assertOk();
        $this->getJson($room)->assertForbidden();
    }

    public function test_the_same_live_session_does_not_duplicate_a_friend_in_the_circle(): void
    {
        [$owner,$peer] = User::factory()->count(2)->create()->all();
        DB::table('friendships')->insert(['sender_id' => $peer->id, 'receiver_id' => $owner->id, 'state' => 'accepted']);
        $group = $this->circle($owner, [$peer]);
        $token = $this->actingAs($owner)->postJson('/api/location/start', [
            'mode' => 'live', 'friend_ids' => [$peer->id], 'circle_ids' => [$group],
        ])->assertOk()->json('live_token');
        $this->postJson('/api/location/update', ['live_token' => $token, 'latitude' => -6.9, 'longitude' => 107.6, 'accuracy' => 8])->assertOk();
        $this->actingAs($peer)->getJson('/api/locations')->assertJsonCount(1)
            ->assertJsonPath('0.circle_id', $group)->assertJsonMissingPath('0.live_token');
        // Setelah keluar, izin pribadi masih berlaku. Nama grup tidak lagi ikut dikirim.
        $this->postJson("/api/circles/$group/leave")->assertOk();
        $this->getJson('/api/locations')->assertJsonCount(1)->assertJsonPath('0.circle_id', null);
        $this->postJson('/api/block/'.$owner->id)->assertOk();
        $this->getJson('/api/locations')->assertExactJson([]);
    }
}
