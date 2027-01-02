<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WithdrawMessageTest extends TestCase
{
    use RefreshDatabase;

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('pesan.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j7xkAAAAASUVORK5CYII='));
    }

    public function test_only_author_in_the_correct_thread_can_withdraw_and_remove_a_photo_and_its_notification(): void
    {
        Storage::fake('local');
        [$me, $peer, $other] = User::factory()->count(3)->create()->all();
        foreach ([$peer, $other] as $friend) {
            DB::table('friendships')->insert(['sender_id' => $me->id, 'receiver_id' => $friend->id, 'state' => 'accepted']);
        }
        $thread = "/api/messages/$peer->id";
        $reverse = "/api/messages/$me->id";
        $this->actingAs($me)->postJson($thread, ['body' => 'Halo'])->assertOk();
        $this->postJson($thread, ['body' => 'Foto sebelum ditarik', 'photo' => $this->photo()])->assertOk();
        $item = DB::table('messages')->latest('id')->first();
        $id = $item->id;
        $this->deleteJson("/api/messages/$other->id/$id")->assertNotFound();
        $this->actingAs($peer)->deleteJson("$reverse/$id")->assertNotFound();
        $this->postJson($reverse, ['body' => 'Baik', 'reply_to' => $id])->assertOk();
        $this->get("$reverse/photo/$id")->assertOk();
        $this->actingAs($me)->deleteJson("$thread/$id")->assertOk();
        $this->deleteJson("$thread/$id")->assertOk();
        $this->assertDatabaseMissing('user_notifications', ['id' => $item->notification_id]);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $peer->id, 'type' => 'chat']);
        Storage::disk('local')->assertMissing($item->photo_path);
        $this->actingAs($peer)->getJson($reverse)->assertJsonPath('1.image', null)
            ->assertJsonPath('1.unread', false)->assertJsonPath('2.quote', 'Pesan ditarik')
            ->assertDontSee('Foto sebelum ditarik');
        $this->get("$reverse/photo/$id")->assertNotFound();
        $this->postJson($reverse, ['body' => 'Tes', 'reply_to' => $id])->assertStatus(422);
        $this->getJson('/api/notifications?summary=1')->assertJsonPath('delivery_ids', [$id - 1]);
    }

    public function test_circle_and_community_cannot_withdraw_each_others_messages(): void
    {
        Storage::fake('local');
        [$me, $peer, $outsider] = User::factory()->count(3)->create()->all();
        $circle = DB::table('circles')->insertGetId(['owner_id' => $me->id, 'name' => 'Keluarga']);
        foreach ([$me, $peer] as $member) {
            DB::table('circle_members')->insert(['user_id' => $member->id, 'circle_id' => $circle, 'state' => 'accepted']);
        }
        $group = $this->actingAs($me)->postJson('/api/communities', ['name' => 'Bandung', 'description' => 'Jelajah Bandung'])->assertOk()->json('id');
        $this->actingAs($peer)->postJson("/api/communities/$group/membership")->assertOk();
        $rooms = ["/api/rooms/c$circle", "/api/rooms/g$group"];
        foreach ($rooms as $index => $room) {
            $this->actingAs($me)->postJson($room, ['body' => 'Foto bersama', 'photo' => $this->photo()])->assertOk();
            $row = DB::table('room_messages')->latest('id')->first();
            $id = $row->id;
            $this->deleteJson($rooms[1 - $index]."/$id")->assertNotFound();
            $this->actingAs($outsider)->deleteJson("$room/$id")->assertForbidden();
            $this->actingAs($peer)->deleteJson("$room/$id")->assertNotFound();
            $this->postJson($room, ['body' => 'Bagus', 'reply_to' => $id])->assertOk();
            $this->actingAs($me)->deleteJson("$room/$id")->assertOk();
            $this->actingAs($peer)->getJson($room)->assertJsonPath('messages.0.image', null)
                ->assertJsonPath('messages.1.quote', 'Pesan ditarik')->assertDontSee('Foto bersama');
            $this->get("$room/photo/$id")->assertNotFound();
            $this->postJson($room, ['body' => 'Tes', 'reply_to' => $id])->assertStatus(422);
            Storage::disk('local')->assertMissing($row->photo_path);
        }
    }
}
