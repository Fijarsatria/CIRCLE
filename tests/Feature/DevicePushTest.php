<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DevicePush;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;
use Tests\TestCase;

class DevicePushTest extends TestCase
{
    use RefreshDatabase;

    private array $device;

    protected function setUp(): void
    {
        parent::setUp();

        config(['circle.push' => ['subject' => 'https://circle.example', ...VAPID::createVapidKeys()]]);
        $this->device = [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/test-browser-1',
            'keys' => ['p256dh' => VAPID::createVapidKeys()['publicKey'], 'auth' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=')],
        ];
    }

    public function test_device_requires_login_and_a_supported_push_service(): void
    {
        $this->postJson('/api/push-device', $this->device)->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->postJson('/api/push-device', [...$this->device, 'endpoint' => 'https://example.com/send'])->assertUnprocessable();
        $this->postJson('/api/push-device', $this->device)->assertOk();
        $this->postJson('/api/push-device', $this->device)->assertOk();
        $this->assertDatabaseCount('push_devices', 1);
        $this->assertStringNotContainsString('test-browser-1', DB::table('push_devices')->value('subscription'));
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId())->deleteJson('/api/push-device')->assertNoContent();
        $this->assertDatabaseCount('push_devices', 0);
    }

    public function test_logout_removes_the_subscription_for_this_session(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/api/push-device', $this->device)->assertOk();
        $this->withCookie(config('session.cookie'), session()->getId())->post('/logout')->assertRedirect('/');
        $this->assertDatabaseCount('push_devices', 0);
    }

    public function test_deliver_skips_read_notices_and_removes_expired_endpoints(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/push-device', $this->device)->assertOk();
        $id = DB::table('user_notifications')->insertGetId(['user_id' => $user->id, 'title' => 'Test', 'message' => 'Pribadi', 'type' => 'chat', 'created_at' => now(), 'read_at' => now()]);
        // Gunakan implementasi Web Push asli dengan respons layanan browser yang disimulasikan.
        $mock = new MockHandler([new Response(201), new Response(410)]);
        $push = new class($mock) extends DevicePush
        {
            public function __construct(private MockHandler $mock) {}

            protected function client(string $type): WebPush
            {
                return new WebPush(['VAPID' => config('circle.push')], [], 5, ['handler' => HandlerStack::create($this->mock)]);
            }
        };
        $push->deliver($user->id, $id, 'chat');
        $this->assertCount(2, $mock);
        DB::table('user_notifications')->where('id', $id)->update(['read_at' => null]);
        $push->deliver($user->id, $id, 'chat');
        $this->assertCount(1, $mock);
        $this->assertSame('aes128gcm', $mock->getLastRequest()->getHeaderLine('Content-Encoding'));
        $this->assertDatabaseCount('push_devices', 1);
        $push->deliver($user->id,$id,'chat');
        $this->assertDatabaseCount('push_devices',0);
    }
}
