<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DiscoveryTest extends TestCase
{
    use RefreshDatabase;

    private function moment(User $author, string $caption, string $audience = 'public'): int
    {
        return DB::table('moments')->insertGetId([
            'user_id' => $author->id, 'caption' => $caption, 'image_path' => 'demo/sunset.svg',
            'place_name' => 'Jalan Braga', 'latitude' => -6.91, 'longitude' => 107.60,
            'audience' => $audience, 'created_at' => now(),
        ]);
    }

    public function test_search_and_author_feed_respect_visibility_and_blocks(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create(['visibility' => 'public', 'name' => 'Naya Putri']);
        $private = User::factory()->create(['visibility' => 'private', 'name' => 'Naya Kedua']);
        $id = $this->moment($author, 'Hujan kemarin');
        $this->moment($author, 'Hujan pribadi', 'self');
        $this->moment($private, 'Hujan tersembunyi');

        $this->get('/search?q=Naya')->assertOk()->assertSee('Naya Putri')->assertDontSee('Naya Kedua');
        $this->get('/search?q=Braga&fragment=1')->assertOk()->assertSee('/?moment='.$id, false)
            ->assertSee('Hujan kemarin')->assertDontSee('Hujan pribadi')->assertDontSee('Hujan tersembunyi');
        $this->get('/moments?author='.$author->id)->assertOk()->assertSee('Hujan kemarin')->assertDontSee('Hujan pribadi');
        $this->get('/moments?author='.$private->id)->assertNotFound();
        $this->actingAs($viewer)->get('/search?q=kemarin')->assertOk()->assertSee('Hujan kemarin');

        DB::table('blocks')->insert(['user_id' => $author->id, 'blocked_id' => $viewer->id]);
        $this->get('/search?fragment=1')->assertOk()->assertDontSee('Naya Putri')->assertDontSee('Jalan Braga');
        $this->get('/moments?author='.$author->id)->assertNotFound();
    }

    public function test_saved_places_are_searchable_only_by_the_owner(): void
    {
        $owner = User::factory()->create();
        DB::table('places')->insert(['user_id' => $owner->id, 'name' => 'Titik Rahasia', 'latitude' => -6, 'longitude' => 107]);
        $this->get('/search?q=Titik')->assertDontSee('Titik Rahasia');
        $this->actingAs(User::factory()->create())->get('/search?q=Titik')->assertDontSee('Titik Rahasia');
        $this->actingAs($owner)->get('/search?q=Titik')->assertSee('Titik Rahasia');
    }

    public function test_bookmarks_are_private_idempotent_and_do_not_grant_access(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create(['visibility' => 'public']);
        $id = $this->moment($author, 'Lari pagi');
        $private = $this->moment($author, 'Rahasia', 'self');
        $url = "/api/moments/{$id}/save";

        $this->putJson($url)->assertUnauthorized();
        $this->actingAs($viewer)->putJson("/api/moments/{$private}/save")->assertNotFound();
        $this->putJson($url)->assertOk();
        $this->putJson($url)->assertOk();
        $this->assertDatabaseCount('saved_moments', 1);
        $this->get('/moments?feed=saved')->assertOk()->assertSee('Lari pagi');
        $this->actingAs($author)->get('/moments?feed=saved')->assertDontSee('Lari pagi');
        $this->deleteJson($url)->assertOk();
        $this->assertDatabaseCount('saved_moments', 1);

        DB::table('moments')->where('id', $id)->update(['status' => 'hidden']);
        $this->actingAs($viewer)->get('/moments?feed=saved&moment='.$id)->assertDontSee('Lari pagi');
        $this->get('/search?q=Lari')->assertDontSee('Lari pagi');
        $this->deleteJson($url)->assertOk();
        $this->assertDatabaseCount('saved_moments', 0);
    }
}
