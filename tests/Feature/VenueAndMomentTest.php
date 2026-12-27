<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MomentLifetime;
use Database\Seeders\BandungSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VenueAndMomentTest extends TestCase
{
    use RefreshDatabase;

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('tempat.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j7xkAAAAASUVORK5CYII='));
    }

    private function position(): array
    {
        return ['latitude' => -6.90278, 'longitude' => 107.6158, 'located_at' => now()->getTimestampMs(), 'accuracy' => 15];
    }

    public function test_location_is_required_and_the_server_resolves_a_nearby_tag(): void
    {
        Storage::fake('local');
        $this->seed(BandungSeeder::class);
        $this->actingAs(User::factory()->create(['visibility' => 'public']));
        $id = DB::table('venues')->where('slug', 'roti-gempol')->value('id');
        $post = ['caption' => 'Pagi di Gempol', 'audience' => 'public', 'photo' => $this->photo(), 'venue_id' => $id, 'place_name' => 'Salah'];
        $this->postJson('/api/moments', $post)->assertJsonValidationErrors(['latitude', 'longitude', 'located_at', 'accuracy']);
        $data = [...$post, ...$this->position()];
        $this->postJson('/api/moments', [...$data, 'accuracy' => 115])->assertJsonValidationErrors('accuracy');
        $this->postJson('/api/moments', [...$data, 'located_at' => now()->subMinutes(3)->getTimestampMs()])->assertJsonValidationErrors('located_at');
        $this->postJson('/api/moments', [...$data, 'latitude' => -7])->assertJsonValidationErrors('venue_id');
        $this->postJson('/api/moments', $data)->assertOk();
        $this->assertDatabaseHas('moments', ['venue_id' => $id, 'place_name' => 'Roti Gempol']);
        $this->assertDatabaseCount('location_shares', 0);
    }

    public function test_moments_disappear_after_24_hours_while_the_venue_and_rating_remain(): void
    {
        $this->freezeSecond();
        Storage::fake('local');
        $this->seed(BandungSeeder::class);
        $this->actingAs(User::factory()->create(['visibility' => 'public']));
        $venue = DB::table('venues')->where('slug', 'roti-gempol')->value('id');
        $this->putJson("/api/venues/{$venue}/rating", ['stars' => 5])->assertOk();
        $post = ['caption' => 'Petualangan pagi', 'audience' => 'public', 'photo' => $this->photo(), 'venue_id' => $venue];
        $id = $this->postJson('/api/moments', [...$post, ...$this->position()])->assertOk()->json('id');
        $this->putJson("/api/moments/{$id}/save")->assertSuccessful();
        $this->travel(86399)->seconds();
        $this->get("/media/{$id}")->assertOk();
        $this->get('/moments?feed=saved')->assertSee('Petualangan pagi');
        $this->travel(1)->seconds();
        $this->get("/media/{$id}")->assertNotFound();
        $this->getJson("/api/moments/{$id}/comments")->assertNotFound();
        $this->getJson('/api/moments')->assertJsonCount(0);
        foreach (['/moments?feed=saved', '/search?q=Petualangan', '/map?moment='.$id] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Petualangan pagi');
        }
        $this->get('/map?venue='.$venue)->assertSee('Roti Gempol')->assertSee('1 penilaian');
        $file = DB::table('moments')->where('id', $id)->value('image_path');
        app(MomentLifetime::class)->prune();
        Storage::disk('local')->assertMissing($file);
        $this->assertDatabaseMissing('moments', ['id' => $id]);
        $this->assertDatabaseHas('moment_history', ['user_id' => auth()->id(), 'moment_id' => $id]);
        $this->get('/profile')->assertOk()->assertSee('Berakhir')->assertDontSee('Petualangan pagi');
        $this->actingAs(User::factory()->create())->get('/profile')->assertDontSee('data-entry="'.$id.'"', false);
    }

    public function test_review_is_required_and_stars_are_unique_per_visitor(): void
    {
        Storage::fake('local');
        [$owner,$visitor,$admin] = User::factory()->count(3)->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($owner)->postJson('/api/venues', [...$this->position(), 'name' => 'Usaha Baru', 'address' => 'Bandung Tengah', 'photo' => $this->photo(),
            'is_business' => 1, 'permission' => 1, 'category' => 'Kerajinan'])->assertOk();
        $id = DB::table('venues')->value('id');
        $review = "/admin/venues/{$id}";
        $rating = "/api/venues/{$id}/rating";
        $photo = "/api/venues/{$id}/photo";
        $this->get($photo)->assertNotFound();
        $this->postJson($review, ['status' => 'published', 'reason' => 'Data lengkap'])->assertForbidden();
        $this->actingAs($visitor)->putJson($rating, ['stars' => 2])->assertNotFound();
        $this->actingAs($admin)->get($photo)->assertOk();
        $this->postJson($review, ['status' => 'published'])->assertJsonValidationErrors('reason');
        $this->post($review, ['status' => 'published', 'reason' => 'Data lengkap'])->assertRedirect('/admin#venues');
        $this->assertDatabaseHas('audit_logs', ['action' => 'venue.published', 'target_id' => $id]);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $owner->id, 'reason' => 'Data lengkap']);
        $this->actingAs($owner)->putJson($rating, ['stars' => 5])->assertForbidden();
        $this->postJson('/api/moments', [...$this->position(), 'venue_id' => $id, 'audience' => 'self', 'caption' => 'Usaha kami', 'photo' => $this->photo()])->assertOk();
        $this->get('/moments')->assertOk()->assertSee('Pengelola usaha');
        $this->actingAs($visitor)->putJson($rating, ['stars' => 6])->assertUnprocessable();
        $this->putJson($rating, ['stars' => 2])->assertOk();
        $this->putJson($rating, ['stars' => 4])->assertOk()->assertJsonPath('votes', 1)->assertJsonPath('mine', 4);
        $this->get($photo)->assertOk();
        $this->postJson('/api/moments', [...$this->position(), 'venue_id' => $id, 'audience' => 'self', 'caption' => 'Kunjungan', 'photo' => $this->photo()])->assertOk();
        $this->get('/moments')->assertOk()->assertDontSee('Pengelola usaha');
        $this->actingAs($admin)->post($review, ['status' => 'hidden', 'reason' => 'Data berubah'])->assertRedirect();
        $this->actingAs($visitor)->get($photo)->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/search?q=Usaha')->assertOk()->assertDontSee('Usaha Baru');
        $this->actingAs($owner)->get('/moments')->assertDontSee('Pengelola usaha');
    }

    public function test_replies_cannot_cross_threads_or_reveal_expired_moments(): void
    {
        [$author,$friend,$other] = User::factory()->count(3)->create(['visibility' => 'public']);
        foreach ([$friend, $other] as $user) {
            DB::table('friendships')->insert(['sender_id' => $author->id, 'receiver_id' => $user->id, 'state' => 'accepted']);
        }
        $post = ['user_id' => $author->id, 'image_path' => 'demo/garden.svg', 'caption' => 'Pagi', 'audience' => 'friends', 'created_at' => now()];
        $one = DB::table('moments')->insertGetId($post);
        $two = DB::table('moments')->insertGetId($post);
        $this->actingAs($friend)->postJson("/api/moments/{$one}/comments", ['body' => 'Halo'])->assertCreated();
        $parent = DB::table('moment_comments')->value('id');
        $reply = ['reply_to' => $parent, 'body' => 'Hai'];
        $this->actingAs($other)->postJson("/api/moments/{$two}/comments", $reply)->assertUnprocessable();
        $this->postJson("/api/moments/{$one}/comments", $reply)->assertCreated();
        $this->assertDatabaseHas('user_notifications', ['user_id' => $friend->id, 'title' => 'Balasan baru']);
        $this->getJson("/api/moments/{$one}/comments")->assertJsonPath('items.0.quote', $friend->name.' · Halo');
        $thread = "/api/messages/{$author->id}";
        $message = ['moment_id' => $one, 'body' => 'Hai'];
        $this->actingAs($friend)->postJson($thread, $message)->assertOk();
        $id = DB::table('messages')->value('id');
        $this->actingAs($other)->postJson($thread, ['body' => 'Lainnya', 'reply_to' => $id])->assertUnprocessable();
        $this->actingAs($friend)->getJson($thread)->assertJsonPath('0.moment_available', true);
        $this->travel(24)->hours();
        $this->getJson($thread)->assertJsonPath('0.moment_available', false);
        $this->postJson($thread, $message)->assertUnprocessable();
    }
}
