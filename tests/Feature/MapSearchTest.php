<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MapSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_search_keeps_valid_points_without_exposing_the_key_or_user_location(): void
    {
        config(['circle.ors_key' => 'test-token']);
        Http::fake(['api.heigit.org/*' => Http::response(['features' => [
            ['properties' => ['name' => 'Jaya Sentosa', 'street' => 'Jalan Sunda', 'city' => 'Bandung', 'housenumber' => '18'], 'geometry' => ['type' => 'Point', 'coordinates' => [107.61, -6.91]]],
            ['properties' => ['street' => 'Jalan Sunda', 'housenumber' => '22'], 'geometry' => ['type' => 'Point', 'coordinates' => [107.617, -6.918]]],
            ['properties' => ['name' => 'Tidak valid'], 'geometry' => ['type' => 'Point', 'coordinates' => [361, 0]]],
            ['properties' => ['name' => 'Tanpa lokasi']],
        ]])]);
        $this->postJson('/api/map/search', ['q' => 'Jaya Sentosa', 'latitude' => 21.4, 'longitude' => 72])
            ->assertOk()->assertJsonCount(2)->assertJsonPath('0.subtitle', 'Jalan Sunda 18, Bandung')
            ->assertJsonPath('0.point', [107.61, -6.91])->assertJsonPath('1.name', 'Jalan Sunda 22')->assertDontSee('test-token');
        Http::assertSent(function (Request $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY), $params);

            return $request->hasHeader('Authorization', 'test-token') && $params['countrycode'] === 'ID'
                && $params['lon'] === '107.614' && $params['lat'] === '-6.914' && $params['q'] === 'Jaya Sentosa'
                && ! isset($params['latitude']) && ! isset($params['longitude']);
        });
    }

    public function test_global_search_removes_country_filter_and_distinguishes_empty_responses_from_outages(): void
    {
        config(['circle.ors_key' => 'test-token']);
        Http::fakeSequence()->push(['features' => []])->pushStatus(429)->pushFailedConnection();
        $this->postJson('/api/map/search', ['q' => 'Tokyo', 'world' => true])->assertOk()->assertExactJson([]);
        Http::assertSent(fn (Request $request) => ! str_contains($request->url(), 'countrycode') && ! str_contains($request->url(), 'lon='));
        $this->postJson('/api/map/search', ['q' => 'Bandung'])->assertStatus(503);
        $this->postJson('/api/map/search', ['q' => 'Sunda'])->assertStatus(503);
    }

    public function test_missing_key_and_invalid_queries_do_not_contact_provider(): void
    {
        Http::fake();
        config(['circle.ors_key' => null]);
        $this->postJson('/api/map/search', ['q' => 'a'])->assertJsonValidationErrors('q');
        $this->postJson('/api/map/search', ['q' => str_repeat('a', 91)])->assertJsonValidationErrors('q');
        $this->postJson('/api/map/search', ['q' => 'Bandung'])->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_map_includes_viewer_and_search_but_only_authenticated_users_get_the_camera(): void
    {
        $this->get('/')->assertOk()->assertSee('id="atlas-query"', false)->assertSee('id="story-viewer"', false)->assertDontSee('id="moment-camera"', false);
        $this->actingAs(User::factory()->create())->get('/map')->assertOk()->assertSee('id="moment-camera"', false)
            ->assertSee('id="lens-file"', false)->assertSee('data-density="sparse"',false)->assertDontSee('id="theme-toggle"',false);
    }
}
