<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Inbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ModerationInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_operational_report_and_restriction_notices_reach_the_correct_accounts(): void
    {
        $reporter = User::factory()->create();
        $subject = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $bystander = User::factory()->create();
        $accountReason = 'Akses dibatasi sesuai aturan komunitas.';

        $this->getJson('/api/notifications')->assertUnauthorized();
        $payload = ['moment_id' => '', 'reported_user_id' => $subject->id, 'reason' => 'Catatan pribadi dari pelapor.'];
        $this->actingAs($reporter)->postJson('/api/reports', $payload)->assertOk();
        $this->postJson('/api/reports', $payload)->assertOk();
        $this->assertDatabaseCount('reports', 1);
        $reportId = DB::table('reports')->value('id');
        $this->getJson('/api/notifications')->assertJsonPath('unread', 1);

        $this->actingAs($subject)->getJson('/api/notifications')->assertJsonPath('unread', 0);
        $this->actingAs($bystander)->postJson("/admin/reports/{$reportId}", ['action' => 'suspend', 'reason' => $accountReason])->assertForbidden();
        $this->actingAs($admin)->getJson('/api/notifications')->assertJsonPath('items.0.title', 'Laporan baru');
        $this->post("/admin/reports/{$reportId}", ['action' => 'suspend', 'reason' => $accountReason])->assertRedirect('/admin#reports');
        $this->postJson("/admin/reports/{$reportId}", ['action' => 'suspend', 'reason' => $accountReason])->assertConflict();

        $this->actingAs($reporter)->getJson('/api/notifications')
            ->assertJsonPath('unread', 2)
            ->assertJsonPath('items.0.title', 'Laporan selesai ditinjau')
            ->assertJsonPath('items.0.reason', $accountReason);
        $this->actingAs($bystander)->getJson('/api/notifications')->assertJsonPath('unread', 0);
        $this->actingAs($subject->fresh())->getJson('/api/locations')->assertForbidden();
        $this->get('/account-status')->assertOk()->assertSee($accountReason)->assertDontSee($payload['reason']);
        $this->getJson('/api/notifications')->assertJsonPath('items.0.title', 'Akun dibatasi')->assertDontSee($payload['reason']);
        $this->post('/logout')->assertRedirect('/');
        $this->post('/login', ['email' => $subject->email, 'password' => 'invalid'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $subject->email, 'password' => 'password'])->assertRedirect('/account-status');
        $this->get('/account-status')->assertOk()->assertSee($accountReason);
    }

    public function test_block_reason_and_mark_read_are_private_to_the_notice_owner(): void
    {
        $blocker = User::factory()->create();
        $peer = User::factory()->create();
        $url = '/api/block/'.$peer->id;
        $reason = 'Catatan blokir pribadi.';

        $this->actingAs($blocker)->postJson($url, ['reason' => $reason])->assertOk();
        $this->postJson($url, ['reason' => $reason])->assertOk();
        $notice = $this->getJson('/api/notifications')
            ->assertJsonPath('unread', 0)
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.reason', $reason);
        $this->assertNotNull($notice->json('items.0.read_at'));

        app(Inbox::class)->send($blocker->id, 'report', 'Status laporan', 'Laporan sudah ditinjau.');
        $id = DB::table('user_notifications')->where('type', 'report')->value('id');
        $this->actingAs($peer)->postJson('/api/notifications/read', ['id' => $id])->assertJsonPath('unread', 0);
        $this->getJson('/api/people')->assertDontSee($reason);
        $this->getJson('/api/notifications')->assertJsonCount(0, 'items');

        $this->actingAs($blocker)->deleteJson($url)->assertOk();
        $this->assertDatabaseMissing('blocks', ['user_id' => $blocker->id, 'blocked_id' => $peer->id]);
        $notice = $this->getJson('/api/notifications')
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('items.0.title', 'Blokir dibuka')
            ->assertJsonPath('items.1.id', $id)
            ->assertJsonPath('items.1.read_at', null);
        $this->assertNotNull($notice->json('items.0.read_at'));
        $this->postJson('/api/notifications/read', ['through' => $id])->assertJsonPath('unread', 0);
    }
}
