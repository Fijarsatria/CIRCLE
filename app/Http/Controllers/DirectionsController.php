<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class DirectionsController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'from' => 'required|array|size:2', 'to' => 'required|array|size:2',
            'from.0' => 'required|numeric|between:-180,180', 'from.1' => 'required|numeric|between:-90,90',
            'to.0' => 'required|numeric|between:-180,180', 'to.1' => 'required|numeric|between:-90,90',
            'profile' => 'required|in:foot-walking,driving-car,cycling-regular',
        ]);
        $key = config('circle.ors_key');
        abort_unless($key, 503, 'Layanan rute belum dikonfigurasi.');
        try {
            $response = Http::timeout(15)->withHeaders(['Authorization' => $key])->post('https://api.heigit.org/openrouteservice/v2/directions/'.$data['profile'].'/geojson', [
                'coordinates' => [array_map('floatval', $data['from']), array_map('floatval', $data['to'])], 'language' => 'id',
            ]);
        } catch (ConnectionException) {
            abort(503, 'Layanan rute belum terhubung. Coba lagi.');
        }
        $route = $response->json('features.0');
        abort_unless($response->successful() && $route, 422, 'Rute belum tersedia. Coba moda atau titik awal lain.');

        return response()->json(['points' => $route['geometry']['coordinates'], 'steps' => $route['properties']['segments'][0]['steps'], 'summary' => $route['properties']['summary']])->header('Cache-Control', 'private, no-store');
    }
}
