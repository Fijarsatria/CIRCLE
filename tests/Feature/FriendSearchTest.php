<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FriendSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_distinguishes_friends_and_the_direction_of_pending_requests(): void
    {
        $viewer = User::factory()->create();
        $friend = User::factory()->create(['name' => 'Alfa']);
        $incoming = User::factory()->create(['name' => 'Beta']);
        $outgoing = User::factory()->create(['name' => 'Charlie']);
        $blocked = User::factory()->create(['name' => 'Delta']);
        DB::table('friendships')->insert([
            ['sender_id' => $viewer->id, 'receiver_id' => $friend->id, 'state' => 'accepted'],
            ['sender_id' => $incoming->id, 'receiver_id' => $viewer->id, 'state' => 'pending'],
            ['sender_id' => $viewer->id, 'receiver_id' => $outgoing->id, 'state' => 'pending'],
        ]);
        DB::table('blocks')->insert(['user_id' => $blocked->id, 'blocked_id' => $viewer->id]);

        $this->actingAs($viewer)->getJson('/api/people')
            ->assertJsonCount(3, 'users')
            ->assertJsonPath('users.0.relationship', 'friends')
            ->assertJsonPath('users.1.relationship', 'incoming')
            ->assertJsonPath('users.2.relationship', 'outgoing')
            ->assertJsonPath('requests.0.user_id', $incoming->id);
        $this->getJson('/api/people?q=Delta')->assertJsonCount(0, 'users');
    }
}
