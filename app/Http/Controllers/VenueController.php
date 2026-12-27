<?php

namespace App\Http\Controllers;

use App\Services\Venues;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class VenueController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            ...Venues::positionRules(),
            'name' => 'required|string|min:3|max:80',
            'address' => 'required|string|min:6|max:200',
            'category' => ['required', Rule::in(Venues::CATEGORIES)],
            'is_business' => 'sometimes|boolean',
            'permission' => 'accepted',
            'photo' => 'required|file|mimes:jpeg,png,webp|max:5120',
        ]);
        $path = $request->file('photo')->store('venues', 'local');
        abort_unless($path, 503);
        unset($data['permission'],$data['located_at'],$data['accuracy'],$data['photo']);
        try {
            DB::table('venues')->insert([...$data, 'photo_path' => $path, 'owner_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return response()->json(['message' => 'Pengajuan diterima. Keputusan admin akan masuk ke Notifikasi.']);
    }

    public function photo(Request $request, int $venue)
    {
        $query = $request->user()?->role === 'admin' ? DB::table('venues as v') : Venues::published();
        $path = $query->where('v.id', $venue)->value('photo_path');
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function rate(Request $request, int $venue)
    {
        $user = $request->user()->id;
        $data = $request->validate(['stars' => 'required|integer|between:1,5', 'review' => 'nullable|string|max:700', 'photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120', 'remove_photo' => 'sometimes|boolean']);
        $place = Venues::published()->where('v.id', $venue)->first();
        abort_unless($place, 404);
        abort_if($place->owner_id === $user, 403, 'Kamu tidak bisa menilai tempat yang kamu ajukan.');
        $key = ['user_id' => $user, 'venue_id' => $venue];
        $old = DB::table('venue_ratings')->where($key)->value('photo_path');
        $path = $request->file('photo')?->store('reviews', 'local');
        abort_if($path === false, 503);
        $changes = ['stars' => $data['stars'], 'updated_at' => now()];
        if (array_key_exists('review', $data)) {
            $changes['review'] = $data['review'];
        }
        if ($path || $request->boolean('remove_photo')) {
            $changes['photo_path'] = $path;
        }
        try {
            DB::table('venue_ratings')->upsert([...$key, ...$changes, 'created_at' => now()], array_keys($key), array_keys($changes));
        } catch (\Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
        if ($old && array_key_exists('photo_path', $changes)) {
            Storage::disk('local')->delete($old);
        }

        return response()->json(Venues::directory($user)->where('v.id', $venue)->first());
    }

    private function visibleReviews(Request $request, int $venue)
    {
        abort_unless(Venues::published()->where('v.id', $venue)->exists(), 404);
        $user = $request->user()?->id;

        return DB::table('venue_ratings as r')->join('users as u', 'u.id', '=', 'r.user_id')->where(['r.venue_id' => $venue, 'u.status' => 'active'])
            ->when($user, fn ($q) => $q->whereNotIn('u.id', DB::table('blocks')->where('user_id', $user)->select('blocked_id'))
                ->whereNotIn('u.id', DB::table('blocks')->where('blocked_id', $user)->select('user_id')));
    }

    public function reviews(Request $request, int $venue)
    {
        $viewer = $request->user()?->id;
        $rows = $this->visibleReviews($request, $venue)->orderByDesc('r.updated_at')->get(['u.id', 'u.name', 'u.visibility', 'r.stars', 'r.review', 'r.photo_path', 'r.updated_at'])->map(fn ($r) => [
            'mine' => $viewer === $r->id, 'name' => $r->visibility === 'public' || $viewer === $r->id ? $r->name : 'Pengunjung',
            'stars' => $r->stars, 'text' => $r->review, 'updated_at' => $r->updated_at,
            'photo' => $r->photo_path ? "/api/venues/$venue/reviews/$r->id/photo" : null,
        ]);

        return response()->json($rows)->header('Cache-Control', 'private, no-store');
    }

    public function reviewPhoto(Request $request, int $venue, int $author)
    {
        $path = $this->visibleReviews($request, $venue)->where('u.id', $author)->value('r.photo_path');
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path,headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
