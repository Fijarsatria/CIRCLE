<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\BandungSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JourneyTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $peer;

    private User $other;

    private array $groups;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeTime();
        Storage::fake('local');
        [$this->owner,$this->peer,$this->other] = User::factory()->count(3)->create()->all();
        DB::table('friendships')->insert(['sender_id' => $this->owner->id, 'receiver_id' => $this->peer->id, 'state' => 'accepted']);
        foreach (['Rumah', 'Kampus'] as $name) {
            $id = DB::table('circles')->insertGetId(['owner_id' => $this->owner->id, 'name' => $name]);
            foreach ([$this->owner, $this->peer] as $member) {
                DB::table('circle_members')->insert(['circle_id' => $id, 'user_id' => $member->id, 'state' => 'accepted']);
            }
            $this->groups[] = $id;
        }
        $this->actingAs($this->owner);
    }

    private function start(): void
    {
        $this->token = $this->postJson('/api/location/start', ['mode' => 'live', 'circle_ids' => $this->groups, 'notify_stop' => true])->assertOk()->json('live_token');
    }

    private function sample(float $latitude = -6.9, float $speed = 0, int $delay = 15, int $accuracy = 5): bool
    {
        $this->travel($delay)->seconds();

        return $this->postJson('/api/location/update', [
            'latitude' => $latitude, 'longitude' => 107.6, 'speed' => $speed, 'accuracy' => $accuracy,
            'captured_at' => now()->getTimestampMs(), 'live_token' => $this->token,
        ])->assertOk()->json('check_in');
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('contoh.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j7xkAAAAASUVORK5CYII='));
    }

    public function test_home_area_and_session_stats_are_private_and_confirmed(): void
    {
        $home = ['name' => 'Rumah', 'latitude' => -6.9, 'longitude' => 107.6, 'radius' => 50, 'require_alerts' => 1];
        $this->postJson('/api/places', $home)->assertUnprocessable();
        $this->postJson('/api/places', $home + ['friends' => [$this->peer->id], 'circles' => $this->groups])->assertOk();
        $this->actingAs($this->other)->getJson('/api/places')->assertExactJson([]);
        $this->actingAs($this->owner);
        $this->start();
        foreach ([-6.9, -6.9, -6.899, -6.899, -6.9, -6.9] as $lat) {
            $this->sample($lat);
        }
        $this->assertDatabaseCount('user_notifications', 2);
        $this->actingAs($this->peer)->getJson('/api/notifications')
            ->assertJsonFragment(['message' => $this->owner->name.' meninggalkan Rumah.'])
            ->assertJsonFragment(['message' => $this->owner->name.' sudah tiba di Rumah.']);
        $this->getJson('/api/locations')->assertJsonPath('0.distance', 222)
            ->assertJsonPath('0.duration_seconds', 75)->assertJsonPath('0.average_speed', 10.7);
        $this->actingAs($this->owner);
        $this->sample(delay: 45);
        $this->getJson('/api/locations')->assertJsonPath('0.distance', 0)->assertJsonPath('0.average_speed', null);
    }

    public function test_live_audience_is_replaced_and_trip_is_not_public(): void
    {
        $this->start();
        $this->sample();
        $this->sample(-6.899, 10);
        $this->actingAs($this->peer)->getJson('/api/locations')->assertJsonCount(2)->assertJsonPath('0.speed', 36)->assertJsonCount(2, '0.trail')->assertJsonMissingPath('0.live_token');
        $this->actingAs($this->other)->getJson('/api/locations')->assertExactJson([]);
        $this->postJson('/api/location/start', ['mode' => 'live', 'circle_ids' => $this->groups])->assertForbidden();
        $this->actingAs($this->owner);
        array_pop($this->groups);
        $this->start();
        $this->sample();
        $this->actingAs($this->peer)->getJson('/api/locations')->assertJsonCount(1)->assertJsonCount(1, '0.trail');
        $this->actingAs($this->owner)->postJson('/api/location/stop')->assertOk();
        $this->assertDatabaseMissing('location_shares', ['state' => 'active']);
    }

    public function test_abrupt_deceleration_asks_only_after_reliable_consecutive_fixes(): void
    {
        foreach (['lag', 'poor', 'normal'] as $case) {
            $this->start();
            $this->sample();
            $this->sample(-6.8997, 12, 3);
            $this->sample(-6.8994, 12, 3);
            $this->assertFalse($this->sample(-6.8993, 0, $case === 'lag' ? 13 : 3, $case === 'poor' ? 50 : 5));
            $this->assertSame($case === 'normal', $this->sample(-6.8993, 0, 3));
        }
        $this->assertDatabaseCount('safety_signals', 0);
        $this->assertDatabaseCount('user_notifications', 0);
    }

    public function test_one_stop_notice_per_recipient_after_a_kilometer_and_three_minutes(): void
    {
        $this->start();
        for ($i = 0; $i <= 10; $i++) {
            $this->sample(-6.9 + 0.001 * $i, 7);
        }
        for ($i = 0; $i < 12; $i++) {
            $this->sample(-6.89);
        }
        $this->assertDatabaseCount('user_notifications', 0);
        $this->sample(-6.89);
        $this->sample(-6.89);
        $this->assertDatabaseCount('user_notifications', 1);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $this->peer->id, 'title' => 'Jeda perjalanan']);
    }

    public function test_invited_friends_can_follow_live_trip_and_receive_area_exit(): void
    {
        DB::table('friendships')->insert([
            'sender_id' => $this->other->id, 'receiver_id' => $this->owner->id, 'state' => 'accepted',
        ]);
        $this->postJson('/api/circles', ['name' => 'Rumah Idaman'])->assertOk();
        $circle = DB::table('circles')->where('name', 'Rumah Idaman')->value('id');
        $inviteUrl = "/api/circles/$circle/invite";
        $this->getJson($inviteUrl.'es')->assertOk()->assertJsonCount(2, 'friends')
            ->assertJsonMissingPath('friends.0.email');

        $stranger = User::factory()->create();
        $this->postJson($inviteUrl, ['friend_ids' => [$this->peer->id, $stranger->id]])->assertUnprocessable();
        $this->assertDatabaseMissing('circle_members', ['circle_id' => $circle, 'user_id' => $this->peer->id]);

        $this->postJson($inviteUrl, ['friend_ids' => [$this->peer->id, $this->other->id]])->assertOk();
        $this->getJson($inviteUrl.'es')->assertJsonPath('friends.0.state', 'invited');
        $this->assertDatabaseCount('user_notifications', 2);
        $this->actingAs($this->peer)->getJson($inviteUrl.'es')->assertForbidden();
        foreach ([$this->peer, $this->other] as $friend) {
            $this->actingAs($friend)->postJson("/api/circles/$circle/respond", ['accept' => true])->assertOk();
        }

        $this->actingAs($this->owner)->postJson('/api/places', [
            'name' => 'Kontrakan', 'latitude' => -6.9, 'longitude' => 107.6, 'circles' => [$circle], 'radius' => 150,
        ])->assertOk();
        $this->groups = [$circle];
        $this->start();
        foreach ([-6.9, -6.9, -6.898, -6.898] as $lat) {
            $this->sample($lat);
        }

        foreach ([$this->peer, $this->other] as $friend) {
            $this->actingAs($friend)->getJson('/api/locations')->assertJsonPath('0.user_id', $this->owner->id)
                ->assertJsonPath('0.latitude', -6.898)
                ->assertJsonCount(2, '0.trail');
            $this->getJson('/api/notifications')->assertJsonFragment(['title' => 'Keluar area']);
        }
    }

    public function test_boundary_requires_confirmation_on_both_sides_and_respects_opt_out(): void
    {
        $this->postJson('/api/places', ['name' => 'Rumah', 'latitude' => -6.9, 'longitude' => 107.6, 'circles' => $this->groups, 'radius' => 150])->assertOk();
        $this->start();
        foreach ([-6.9, -6.9, -6.89865, -6.898, -6.9] as $lat) {
            $this->sample($lat);
        }
        $this->assertDatabaseCount('user_notifications', 0);
        foreach ([-6.898, -6.898, -6.9, -6.9] as $lat) {
            $this->sample($lat);
        }
        $this->assertDatabaseHas('user_notifications', ['title' => 'Keluar area']);
        $this->assertDatabaseHas('user_notifications', ['title' => 'Tiba di area']);
        $id = DB::table('places')->value('id');
        $this->assertNotNull(DB::table('places')->value('last_visit'));
        $this->patchJson("/api/places/$id/alerts", [])->assertOk();
        $this->sample(-6.898);
        $this->sample(-6.898);
        $this->assertDatabaseCount('user_notifications', 2);
    }

    public function test_sos_deduplicates_and_expires_and_rechecks_access(): void
    {
        $this->postJson('/api/sos', ['friends' => [$this->other->id]])->assertUnprocessable();
        $this->postJson('/api/sos', ['circles' => $this->groups, 'friends' => [$this->peer->id], 'latitude' => -6.9, 'longitude' => 107.6, 'accuracy' => 8, 'located_at' => now()->getTimestampMs()])->assertOk();
        $this->assertDatabaseCount('user_notifications', 1);
        $url = '/api/sos/'.DB::table('safety_signals')->value('id');
        $this->actingAs($this->other)->getJson($url)->assertNotFound();
        $this->actingAs($this->peer)->getJson($url)->assertOk()->assertJsonMissingPath('recipients');
        $this->getJson('/api/notifications?summary=1&after=0')->assertJsonPath('safety_alerts.0.type', 'sos');
        DB::table('blocks')->insert(['user_id' => $this->peer->id, 'blocked_id' => $this->owner->id]);
        $this->getJson($url)->assertNotFound();
        DB::table('blocks')->where('user_id', $this->peer->id)->delete();
        $this->travel(31)->minutes();
        $this->getJson($url)->assertNotFound();
    }

    public function test_saved_venue_visit_is_recorded_only_after_a_valid_tag(): void
    {
        $this->seed(BandungSeeder::class);
        $v = DB::table('venues')->where('slug', 'roti-gempol')->first();
        $this->postJson('/api/places', ['name' => 'Sarapan', 'latitude' => 0, 'longitude' => 0, 'venue_id' => $v->id])->assertOk();
        $tag = ['caption' => 'Sarapan', 'audience' => 'self', 'venue_id' => $v->id, 'accuracy' => 10, 'located_at' => now()->getTimestampMs()];
        $this->postJson('/api/moments', [...$tag, 'latitude' => 0, 'longitude' => 0, 'photo' => $this->photo()])->assertUnprocessable();
        $this->assertNull(DB::table('places')->value('last_visit'));
        $this->postJson('/api/moments', [...$tag, 'latitude' => $v->latitude, 'longitude' => $v->longitude, 'photo' => $this->photo()])->assertOk();
        $this->assertNotNull(DB::table('places')->value('last_visit'));
    }

    public function test_duplicate_gps_sample_leaves_both_recipient_types_unchanged(): void
    {
        $this->token = $this->postJson('/api/location/start', [
            'mode' => 'live',
            'circle_ids' => $this->groups,
            'friend_ids' => [$this->peer->id],
        ])->assertOk()->json('live_token');

        $this->sample();
        $capturedAt = now()->getTimestampMs();
        $this->travel(3)->seconds();

        // Waktu ukur tetap sama walau permintaan kedua tiba lebih lambat.
        $this->postJson('/api/location/update', [
            'latitude' => -6.8998,
            'longitude' => 107.6,
            'accuracy' => 5,
            'captured_at' => $capturedAt,
            'live_token' => $this->token,
        ])->assertOk()->assertExactJson([
            'message' => 'Sampel lama diabaikan.',
            'check_in' => false,
        ]);

        foreach (['location_shares', 'friend_shares'] as $table) {
            $positions = DB::table($table)->where('live_token', $this->token)->pluck('latitude');
            $this->assertCount($table === 'location_shares' ? 2 : 1, $positions);
            foreach ($positions as $latitude) {
                $this->assertEqualsWithDelta(-6.9, $latitude, 0.00001);
            }
        }
    }

    public function test_slow_network_cannot_move_pin_back_to_an_older_fix(): void
    {
        $this->start();
        $this->sample();
        $t = now()->getTimestampMs();
        $this->sample(-6.8998, 7, 3);
        $this->postJson('/api/location/update', ['latitude' => -6.9, 'longitude' => 107.6, 'accuracy' => 8, 'speed' => 0, 'captured_at' => $t, 'live_token' => $this->token])->assertOk()->assertJsonPath('check_in', false);
        $this->assertEqualsWithDelta(-6.8998, DB::table('location_shares')->value('latitude'), 0.00001);
        $this->travel(61)->seconds();
        $this->actingAs($this->peer)->getJson('/api/locations')->assertExactJson([]);
    }

    public function test_route_modes_are_constrained_and_key_is_server_side(): void
    {
        config(['circle.ors_key' => 'test-only']);
        $coordinates = [[107.61, -6.91], [107.62, -6.9]];
        $data = ['from' => $coordinates[0], 'to' => $coordinates[1]];
        Http::fake(['api.heigit.org/*' => Http::response(['features' => [['geometry' => ['coordinates' => $coordinates], 'properties' => ['segments' => [['steps' => []]], 'summary' => ['distance' => 1400, 'duration' => 180]]]]])]);
        $this->postJson('/api/directions', [...$data, 'profile' => 'unknown'])->assertUnprocessable();
        Http::assertNothingSent();
        foreach (['foot-walking', 'cycling-regular', 'driving-car'] as $mode) {
            $result = $this->postJson('/api/directions', [...$data, 'profile' => $mode])->assertOk()->assertJsonPath('points', $coordinates);
            $this->assertStringNotContainsString('test-only', $result->content());
        }
        Http::assertSentCount(3);
    }

    public function test_chat_and_saved_media_are_private_and_review_can_be_edited(): void
    {
        $this->postJson('/api/places', ['name' => 'Kos', 'latitude' => -6.9, 'longitude' => 107.6, 'media' => $this->photo()])->assertOk();
        $place = $this->getJson('/api/places')->assertOk()->json('0.media');
        $this->get($place)->assertOk();
        $this->putJson($place, ['media' => $this->photo()])->assertOk();
        $this->assertCount(1, Storage::disk('local')->files('places'));
        $this->postJson('/api/messages/'.$this->peer->id, ['photo' => $this->photo()])->assertOk();
        $message = '/api/messages/'.$this->owner->id.'/photo/'.DB::table('messages')->value('id');
        $this->actingAs($this->peer)->get($message)->assertOk();
        $this->getJson($place)->assertNotFound();
        $this->putJson($place, ['media' => $this->photo()])->assertNotFound();
        $this->actingAs($this->other)->getJson($message)->assertForbidden();
        $this->seed(BandungSeeder::class);
        $path = '/api/venues/'.DB::table('venues')->value('id');
        $this->putJson($path.'/rating', ['stars' => 4, 'review' => 'Enak', 'photo' => $this->photo()])->assertOk();
        $url = $this->getJson($path.'/reviews')->assertJsonPath('0.text', 'Enak')->json('0.photo');
        $this->get($url)->assertOk();
        $this->putJson($path.'/rating', ['stars' => 5, 'review' => 'Sangat enak', 'remove_photo' => 1])->assertOk();
        $this->get($url)->assertNotFound();
        $this->getJson($path.'/reviews')->assertJsonCount(1)->assertJsonPath('0.text', 'Sangat enak');
    }

    public function test_uncertain_fix_interrupts_boundary_confirmation(): void
    {
        $this->postJson('/api/places', ['name' => 'Rumah', 'latitude' => -6.9, 'longitude' => 107.6, 'circles' => $this->groups, 'radius' => 150])->assertOk();
        $this->start();
        $this->sample();
        $this->sample();
        $this->sample(-6.898);
        $this->sample(-6.9, 0, 10, 80);
        $this->sample(-6.898, 0, 10);
        $this->assertDatabaseCount('user_notifications', 0);
        $this->sample(-6.898);
        $this->assertDatabaseCount('user_notifications', 1);
    }

    public function test_inactive_friend_is_not_a_valid_direct_recipient_on_update(): void
    {
        $this->token = $this->postJson('/api/location/start', ['mode' => 'live', 'friend_ids' => [$this->peer->id]])->assertOk()->json('live_token');
        $this->sample();
        DB::table('users')->where('id', $this->peer->id)->update(['status' => 'suspended']);
        $this->postJson('/api/location/update', ['latitude' => -6.9, 'longitude' => 107.6, 'accuracy' => 5, 'live_token' => $this->token])->assertConflict();
    }

    public function test_sender_can_only_submit_one_circle_selector_and_lists_have_consecutive_keys(): void
    {
        $this->postJson('/api/location/start', ['mode' => 'live', 'circle_id' => $this->groups[0], 'circle_ids' => $this->groups])->assertUnprocessable();
        $this->postJson('/api/location/start', ['mode' => 'live', 'circle_ids' => ['home' => $this->groups[0]]])->assertUnprocessable();
    }

    public function test_rating_summary_uses_the_same_authors_as_the_visible_reviews(): void
    {
        $this->seed(BandungSeeder::class);
        $venue = DB::table('venues')->value('id');
        $url = "/api/venues/$venue";
        $this->actingAs($this->peer)->putJson($url.'/rating', ['stars' => 1])->assertOk();
        $this->actingAs($this->owner)->postJson('/api/block/'.$this->peer->id)->assertOk();
        $this->getJson($url.'/reviews')->assertJsonCount(0);
        $this->putJson($url.'/rating', ['stars' => 5])->assertOk()->assertJsonPath('votes', 1)->assertJsonPath('score', 5);
        $this->actingAs($this->other)->getJson($url.'/reviews')->assertJsonCount(2);
    }
}
