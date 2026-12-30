<?php

namespace App\Http\Controllers;

use App\Services\MomentTag;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MapSearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate(['q' => 'required|string|min:2|max:90', 'world' => 'sometimes|boolean', 'for_moment' => 'sometimes|boolean']);
        $key = config('circle.ors_key');
        abort_unless($key, 503, 'Pencarian luar sedang tidak tersedia.');

        // Titik acuan Bandung tetap. Jangan teruskan GPS, identitas atau cookie pengguna.
        $params = ['q' => $data['q'], 'limit' => 12];
        if (! ($data['world'] ?? false)) {
            $params += ['countrycode' => 'ID', 'lon' => 107.614, 'lat' => -6.914];
        }
        try {
            $response = Http::connectTimeout(3)->timeout(7)->withHeaders(['Authorization' => $key])
                ->get('https://api.heigit.org/photon/v1/api', $params);
        } catch (ConnectionException) {
            abort(503, 'Pencarian tempat terputus. Coba lagi.');
        }
        abort_unless($response->successful() && is_array($response->json('features')), 503, 'Pencarian luar sedang tidak tersedia.');
        $results = collect($response->json('features'))->map(function ($feature) {
            $properties = $feature['properties'] ?? [];
            $xy = $feature['geometry']['coordinates'] ?? [];
            $street = trim(($properties['street'] ?? '').' '.($properties['housenumber'] ?? ''));
            $name = trim($properties['name'] ?? '') ?: $street;
            if (! $name || ($feature['geometry']['type'] ?? '') !== 'Point'
                || ! is_numeric($xy[0] ?? null) || ! is_numeric($xy[1] ?? null)
                || abs($xy[0]) > 180 || abs($xy[1]) > 90) {
                return null;
            }

            $address = collect([$street, $properties['district'] ?? null, $properties['city'] ?? null,
                $properties['state'] ?? null, $properties['country'] ?? null])
                ->filter(fn ($value) => is_string($value) && $value !== '' && $value !== $name)->unique()->implode(', ');

            return ['name' => $name, 'subtitle' => $address ?: 'OpenStreetMap', 'point' => [(float) $xy[0], (float) $xy[1]]];
        })->filter()->values();

        if ($request->boolean('for_moment') && $request->user()) {
            $results = $results->map(fn ($hit) => $hit + [
                'tag' => MomentTag::issue($hit, $request->user()->id),
            ]);
        }

        return response()->json($results)->header('Cache-Control', 'private, no-store');
    }
}
