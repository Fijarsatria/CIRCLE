<?php

namespace App\Http\Controllers;

use App\Services\Recipients;
use App\Services\Venues;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PlaceController extends Controller
{
    private function own(Request $request)
    {
        return DB::table('places')->where('user_id', $request->user()->id);
    }

    public function places(Request $request)
    {
        $venues = Venues::published()->whereIn('v.id', $this->own($request)->select('venue_id'))->get()->keyBy('id');

        return $this->own($request)->latest('id')->get()->each(function ($p) use ($venues) {
            $venue = $venues->get($p->venue_id);
            $p->media = $p->media_path ? '/api/places/'.$p->id.'/media' : ($venue?->photo_url ?: ($venue ? '/api/venues/'.$venue->id.'/photo' : null));
            $p->video = in_array(pathinfo($p->media_path ?? '', PATHINFO_EXTENSION), ['mp4', 'webm']);
            $p->alerts = json_decode($p->alerts ?? 'null', true);
            unset($p->media_path,$p->boundary);
        });
    }

    private function settings(Request $request)
    {
        $rules = $request->validate([...Recipients::RULES, 'radius' => 'sometimes|integer|in:50,100,150,250,500']);
        if (empty($rules['circles']) && empty($rules['friends'])) {
            abort_if($request->boolean('require_alerts'), 422, 'Pilih teman atau Circle yang akan menerima kabar.');

            return null;
        }
        abort_if(app(Recipients::class)->resolve($request->user()->id, $rules, true)->isEmpty(), 422, 'Belum ada penerima aktif. Pilih teman atau tunggu anggota menerima undangan Circle.');

        return json_encode(['radius' => 150, ...$rules]);
    }

    public function alerts(Request $request, int $place)
    {
        $query = $this->own($request)->where('id', $place);
        abort_unless($query->exists(), 404);
        $query->update(['alerts' => $this->settings($request), 'boundary' => null, 'updated_at' => now()]);

        return response()->json(['message' => 'Pengingat diperbarui.']);
    }

    public function savePlace(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:80', 'note' => 'nullable|string|max:160', 'latitude' => 'required|numeric|between:-90,90', 'longitude' => 'required|numeric|between:-180,180', 'media' => 'nullable|file|mimes:jpeg,png,webp,mp4,webm|max:30720', 'venue_id' => 'nullable|integer']);
        $data['alerts'] = $this->settings($request);
        if (! empty($data['venue_id'])) {
            $v = Venues::published()->where('v.id', $data['venue_id'])->first();
            abort_unless($v, 404);
            $data['latitude'] = $v->latitude;
            $data['longitude'] = $v->longitude;
        }
        if (isset($data['media'])) {
            $data['media_path'] = $request->file('media')->store('places', 'local');
            abort_unless($data['media_path'], 503);
        }
        unset($data['media']);
        $data['note'] ??= '';
        try {
            DB::table('places')->insert([...$data, 'user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        } catch (\Throwable $e) {
            if (isset($data['media_path'])) {
                Storage::disk('local')->delete($data['media_path']);
            }
            throw $e;
        }

        return response()->json(['message' => $data['alerts'] ? 'Area tersimpan. Kabar dikirim saat Lokasi live aktif.' : 'Tempat disimpan untukmu.']);
    }

    public function replaceMedia(Request $request, int $place)
    {
        $query = $this->own($request)->where('id', $place);
        abort_unless($query->exists(), 404);
        $request->validate(['media' => 'required|file|mimes:jpeg,png,webp,mp4,webm|max:30720']);
        $path = $request->file('media')->store('places', 'local');
        abort_unless($path, 503);
        try {
            $old = DB::transaction(function () use ($query, $path) {
                $row = $query->lockForUpdate()->first();
                abort_unless($row, 404);
                $query->update(['media_path' => $path, 'updated_at' => now()]);

                return $row->media_path;
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return response()->json(['message' => 'Media tempat diperbarui.']);
    }

    public function media(Request $request, int $place)
    {
        $path = $this->own($request)->where('id', $place)->value('media_path');
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'])->setPrivate();
    }

    public function deletePlace(Request $request, int $place)
    {
        $query = $this->own($request)->where('id', $place);
        $path = $query->value('media_path');
        abort_unless($query->delete(), 404);
        if ($path) {
            Storage::disk('local')->delete($path);
        }

        return response()->json(['message' => 'Tempat dihapus.']);
    }
}
