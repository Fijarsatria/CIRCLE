<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NavigationNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_filters_preserve_unread_counts_and_safety_alerts(): void
    {
        $viewer = User::factory()->create();
        $other = User::factory()->create();
        foreach (['sos', 'friend', 'report'] as $type) {
            foreach ([$viewer, $other] as $user) {
                DB::table('user_notifications')->insert([
                    'user_id' => $user->id, 'type' => $type, 'title' => $type,
                    'message' => 'Kabar baru', 'created_at' => now(),
                ]);
            }
        }

        $this->get('/settings')->assertRedirect('/login');
        $this->get('/notifications')->assertRedirect('/login');
        $this->actingAs($viewer)->get('/settings')->assertOk()->assertSee('data-tone="lime"', false);
        $this->get('/notifications')->assertOk()->assertSee('id="inbox-list"', false)
            ->assertDontSee('class="sheet inbox-sheet"', false);
        foreach (['journey' => 'sos', 'social' => 'friend', 'account' => 'report'] as $filter => $type) {
            $this->getJson("/api/notifications?category={$filter}&after=0")->assertOk()
                ->assertJsonCount(1, 'items')->assertJsonPath('items.0.type', $type)
                ->assertJsonPath('unread', 3)->assertJsonPath('safety_alerts.0.type', 'sos');
        }
        $this->getJson('/api/notifications?category=invalid')->assertUnprocessable();
    }

    public function test_chat_and_friend_alerts_keep_separate_unread_counts(): void
    {
        $viewer = User::factory()->create();
        $sender = User::factory()->create();
        $otherFriend = User::factory()->create();
        $requester = User::factory()->create();
        $this->connect($viewer, $sender);
        $this->connect($viewer, $otherFriend);

        $this->actingAs($requester)->postJson('/api/friends', ['user_id' => $viewer->id])->assertOk();
        $this->actingAs($sender)->postJson("/api/messages/{$viewer->id}", ['body' => 'Pesan privat.'])->assertOk();
        $this->getJson('/api/notifications?summary=1')->assertJsonPath('unread_by_type.chat', 0);
        $this->actingAs($otherFriend)->postJson("/api/messages/{$viewer->id}", ['body' => 'Percakapan lain.'])->assertOk();

        $this->actingAs($viewer)->get('/friends')->assertOk()
            ->assertSee('data-nav-notification="chat"', false)
            ->assertSee('data-nav-notification="friend"', false);
        $this->getJson('/api/notifications')
            ->assertJsonPath('unread', 3)
            ->assertJsonPath('unread_by_type.chat', 2)
            ->assertJsonPath('unread_by_type.friend', 1)
            ->assertJsonPath('items.0.url', "/chat?with={$otherFriend->id}")
            ->assertDontSee('Pesan privat.');

        $this->getJson("/api/messages/{$sender->id}")->assertJsonPath('0.body', 'Pesan privat.');
        $conversation = $this->getJson("/api/messages/{$sender->id}?with_notification_ids=1")
            ->assertJsonPath('messages.0.body', 'Pesan privat.')
            ->assertJsonCount(1, 'unread_notification_ids');

        $this->actingAs($sender)->postJson("/api/messages/{$viewer->id}", ['body' => 'Datang sesudah percakapan dimuat.'])->assertOk();
        $this->postJson('/api/notifications/read', ['ids' => $conversation->json('unread_notification_ids')])
            ->assertJsonPath('unread', 0);
        $this->actingAs($viewer)->postJson('/api/notifications/read', ['ids' => $conversation->json('unread_notification_ids')])
            ->assertJsonPath('unread', 3)
            ->assertJsonPath('unread_by_type.chat', 2)
            ->assertJsonPath('unread_by_type.friend', 1);

        $latest = $this->getJson('/api/notifications')->json('items.0.id');
        $this->postJson('/api/notifications/read', ['through' => $latest])
            ->assertJsonPath('unread', 0)
            ->assertJsonPath('unread_by_type.chat', 0)
            ->assertJsonPath('unread_by_type.friend', 0);
    }

    public function test_responding_to_one_request_clears_only_that_notification(): void
    {
        $recipient = User::factory()->create();
        $acceptedSender = User::factory()->create();
        $declinedSender = User::factory()->create();
        $payload = ['user_id' => $recipient->id];

        $this->actingAs($acceptedSender)->postJson('/api/friends', $payload)->assertOk();
        $this->actingAs($declinedSender)->postJson('/api/friends', $payload)->assertOk();
        $requests = DB::table('friendships')->where('receiver_id', $recipient->id)->pluck('id', 'sender_id');
        $accepted = $requests[$acceptedSender->id];
        $declined = $requests[$declinedSender->id];
        $this->postJson("/api/friends/{$accepted}/respond", ['accept' => true])->assertNotFound();

        $this->actingAs($recipient)->getJson('/api/notifications?summary=1')
            ->assertJsonPath('unread_by_type.friend', 2);
        $this->postJson("/api/friends/{$accepted}/respond", ['accept' => true])->assertOk();
        $notice = $this->getJson('/api/notifications')->assertJsonPath('unread', 1)
            ->assertJsonPath('unread_by_type.friend', 1)
            ->assertJsonPath('items.0.url', "/friends?request={$declined}#friend-requests")
            ->assertJsonPath('items.0.read_at', null);
        $this->assertNotNull($notice->json('items.1.read_at'));

        $this->postJson("/api/friends/{$declined}/respond", ['accept' => false])->assertOk();
        $this->getJson('/api/notifications?summary=1')->assertJsonPath('unread_by_type.friend', 0);
        $this->actingAs($acceptedSender)->getJson('/api/notifications')
            ->assertJsonPath('unread_by_type.friend', 1)
            ->assertJsonPath('items.0.title', 'Permintaan diterima');
        $this->actingAs($declinedSender)->getJson('/api/notifications?summary=1')
            ->assertJsonPath('unread_by_type.friend', 0);
    }

    public function test_blocking_a_request_sender_clears_the_pending_request_badge(): void
    {
        $viewer = User::factory()->create();
        $sender = User::factory()->create();
        $this->actingAs($sender)->postJson('/api/friends', ['user_id' => $viewer->id])->assertOk();
        $this->actingAs($viewer)->postJson("/api/block/{$sender->id}")->assertOk();
        $this->getJson('/api/notifications?summary=1')->assertJsonPath('unread', 0);
    }

    public function test_existing_notifications_are_linked_or_marked_read_by_the_data_migration(): void
    {
        $viewer = User::factory()->create();
        $accepted = User::factory()->create(['name' => 'Rafi']);
        $pending = User::factory()->create(['name' => 'Sari']);
        $time = now()->startOfSecond();

        foreach ([$accepted, $pending] as $sender) {
            DB::table('friendships')->insert([
                'sender_id' => $sender->id,
                'receiver_id' => $viewer->id,
                'state' => $sender->is($accepted) ? 'accepted' : 'pending',
                'created_at' => $time,
                'updated_at' => $time,
            ]);
            DB::table('user_notifications')->insert([
                'user_id' => $viewer->id,
                'type' => 'friend',
                'title' => 'Permintaan pertemanan',
                'message' => $sender->name.' ingin berteman denganmu.',
                'url' => '/friends#friend-requests',
                'created_at' => $time->copy()->addSecond(),
            ]);
        }
        DB::table('user_notifications')->insert([
            'user_id' => $viewer->id,
            'type' => 'block',
            'title' => 'Blokir dibuka',
            'message' => 'Riwayat dari versi lama.',
            'created_at' => $time,
        ]);

        $migration = require database_path('migrations/2026_12_08_000001_sync_friend_action_notifications.php');
        $migration->up();

        $friendship = DB::table('friendships')->where('sender_id', $pending->id)->value('id');
        $this->actingAs($viewer)->getJson('/api/notifications')->assertJsonPath('unread', 1)
            ->assertJsonPath('items.1.url', "/friends?request={$friendship}#friend-requests");
        $this->postJson("/api/friends/{$friendship}/respond", ['accept' => true])->assertOk();
        $this->getJson('/api/notifications?summary=1')->assertJsonPath('unread', 0);
    }

    public function test_chat_popups_only_include_new_unread_messages_for_the_recipient(): void
    {
        $viewer = User::factory()->create();
        $sender = User::factory()->create(['name' => 'Roby']);
        $this->connect($viewer, $sender);

        $this->actingAs($sender)->postJson("/api/messages/{$viewer->id}", ['body' => 'Pesan sebelum halaman dibuka.'])->assertOk();
        $cursor = $this->actingAs($viewer)->getJson('/api/notifications?summary=1')->json('latest_id');
        $this->getJson('/api/notifications?summary=1&after='.$cursor)->assertJsonCount(0, 'chat_alerts');

        $this->actingAs($sender)->postJson("/api/messages/{$viewer->id}", ['body' => 'Isi chat tetap privat.'])->assertOk();
        $this->getJson('/api/notifications?summary=1&after=0')->assertJsonCount(0, 'chat_alerts');
        $result = $this->actingAs($viewer)->getJson('/api/notifications?summary=1&after='.$cursor)
            ->assertJsonCount(1, 'chat_alerts')
            ->assertJsonPath('chat_alerts.0.title', 'Pesan dari Roby')
            ->assertJsonPath('chat_alerts.0.url', "/chat?with={$sender->id}")
            ->assertDontSee('Isi chat tetap privat.');
        $this->getJson('/api/notifications?summary=1&after='.$result->json('latest_id'))
            ->assertJsonCount(0, 'chat_alerts');

        $this->postJson('/api/notifications/read', ['id' => $result->json('chat_alerts.0.id')])->assertOk();
        $this->getJson('/api/notifications?summary=1&after='.$cursor)->assertJsonCount(0, 'chat_alerts');
        $this->getJson('/api/notifications?summary=1&after=-1')->assertUnprocessable();
    }

    private function connect(User $viewer, User $peer): void
    {
        DB::table('friendships')->insert(['sender_id' => $viewer->id, 'receiver_id' => $peer->id, 'state' => 'accepted']);
    }
}
