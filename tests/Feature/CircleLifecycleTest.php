<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CircleLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $guest;

    private int $circle;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->guest] = User::factory()->count(2)->create()->all();
        $this->actingAs($this->owner)->postJson('/api/circles', ['name' => 'Belajar'])->assertOk();
        $this->circle = DB::table('circles')->value('id');
        $this->invite();
    }

    private function invite(): void
    {
        $this->actingAs($this->owner)->postJson("/api/circles/$this->circle/invite", ['email' => $this->guest->email])->assertOk();
    }

    private function respond(bool $accept): void
    {
        $this->actingAs($this->guest)->postJson("/api/circles/$this->circle/respond", compact('accept'))->assertOk();
    }

    public function test_declined_and_left_are_not_displayed_as_pending_or_as_active_circles(): void
    {
        $this->respond(false);
        $this->get('/circles?fragment=1')->assertDontSee('Belajar');
        $this->actingAs($this->owner)->getJson("/api/circles/$this->circle")->assertJsonCount(1);
        $this->invite();
        $this->respond(true);
        $this->postJson("/api/circles/$this->circle/leave")->assertOk();
        $this->get('/circles?fragment=1')->assertDontSee('Belajar');
        $this->actingAs($this->owner)->getJson("/api/circles/$this->circle")->assertJsonCount(1);
    }

    public function test_blocking_cancels_the_pending_invite_even_if_later_unblocked(): void
    {
        $this->actingAs($this->guest)->postJson('/api/block/'.$this->owner->id)->assertOk();
        $this->deleteJson('/api/block/'.$this->owner->id)->assertOk();
        $this->postJson("/api/circles/$this->circle/respond", ['accept' => true])->assertNotFound();
        $this->getJson("/api/rooms/c$this->circle")->assertForbidden();
        $this->invite();
        $this->respond(true);
    }

    public function test_only_the_answered_invitation_is_marked_read(): void
    {
        $this->actingAs($this->owner)->postJson('/api/circles', ['name' => 'Proyek'])->assertOk();
        $second = DB::table('circles')->max('id');
        $this->postJson("/api/circles/$second/invite", ['email' => $this->guest->email])->assertOk();
        $this->respond(true);
        $this->getJson('/api/notifications')->assertJsonPath('unread', 1);
        $this->assertDatabaseHas('user_notifications', ['url' => "/circles#circle-$second", 'read_at' => null]);
    }

    public function test_block_does_not_leave_a_badge_for_an_unreachable_chat(): void
    {
        DB::table('friendships')->insert(['sender_id' => $this->owner->id, 'receiver_id' => $this->guest->id, 'state' => 'accepted']);
        $this->actingAs($this->owner)->postJson('/api/messages/'.$this->guest->id, ['body' => 'Halo'])->assertOk();
        $this->actingAs($this->guest)->getJson('/api/notifications')->assertJsonPath('unread_by_type.chat', 1);
        $this->postJson('/api/block/'.$this->owner->id)->assertOk();
        $this->getJson('/api/notifications')->assertJsonPath('unread_by_type.chat', 0);
    }
}
