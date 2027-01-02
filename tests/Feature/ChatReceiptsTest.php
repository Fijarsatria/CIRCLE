<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChatReceiptsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_recipient_can_acknowledge_delivery_and_reading(): void
    {
        [$sender, $receiver, $other] = User::factory()->count(3)->create()->all();
        DB::table('friendships')->insert([
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'state' => 'accepted',
        ]);

        $thread = '/api/messages/'.$receiver->id;
        $this->actingAs($sender)->postJson($thread, ['body' => 'Sudah sampai?'])->assertOk();
        $id = DB::table('messages')->value('id');
        $receipt = '/api/chat/receipts';

        $this->postJson($receipt, ['ids' => [$id], 'state' => 'read'])->assertOk();
        $this->actingAs($other)->postJson($receipt, ['ids' => [$id], 'state' => 'read'])->assertOk();
        $this->actingAs($sender)->getJson($thread)->assertJsonPath('0.receipt', 'sent');

        $this->actingAs($receiver)->getJson('/api/notifications?summary=1')->assertJsonPath('delivery_ids', [$id]);
        $this->postJson($receipt, ['ids' => [$id], 'state' => 'delivered'])->assertOk();
        $this->getJson('/api/notifications?summary=1')->assertJsonPath('delivery_ids', []);
        $this->actingAs($sender)->getJson($thread)->assertJsonPath('0.receipt', 'delivered');

        $this->actingAs($receiver)->getJson('/api/messages/'.$sender->id)->assertJsonPath('0.unread', true);
        $this->postJson($receipt, ['ids' => [$id], 'state' => 'read'])->assertOk();
        $this->postJson($receipt, ['ids' => [$id], 'state' => 'delivered'])->assertOk();
        $this->actingAs($sender)->getJson($thread)->assertJsonPath('0.receipt', 'read');
    }
}
