<?php

namespace App\Http\Controllers;

use App\Services\Inbox;
use App\Services\Recipients;
use App\Services\Venues;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SafetyController extends Controller
{
    public function send(Request $request, Recipients $people, Inbox $inbox)
    {
        $user = $request->user();
        $targets = $request->validate(Recipients::RULES);
        $ids = $people->resolve($user->id, $targets, true);
        abort_if($ids->isEmpty(), 422, 'Pilih teman atau Circle yang memiliki penerima aktif.');
        $fix = $request->hasAny(['latitude', 'longitude']) ? $request->validate(Venues::positionRules()) : [];
        DB::transaction(function () use ($user, $targets, $ids, $fix, $inbox) {
            $id = DB::table('safety_signals')->insertGetId(['user_id' => $user->id, 'recipients' => json_encode([...$targets, 'ids' => $ids->values()]), 'latitude' => $fix['latitude'] ?? null, 'longitude' => $fix['longitude'] ?? null, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($ids as $peer) {
                $inbox->send($peer, 'sos', 'SOS dari '.$user->name, 'Saya butuh bantuan. Tolong hubungi saya sekarang.'.($fix ? ' Lokasi tersedia 30 menit.' : ' Lokasi belum tersedia.'), url: '/map?signal='.$id);
            }
        });

        return response()->json(['message' => 'SOS masuk ke notifikasi '.$ids->count().' penerima.'.($fix ? '' : ' Dikirim tanpa lokasi.')]);
    }

    public function show(Request $request, int $signal, Recipients $people)
    {
        $row = DB::table('safety_signals as s')->join('users as u', 's.user_id', '=', 'u.id')->where('s.id', $signal)->where('u.status', 'active')->where('s.created_at', '>', now()->subMinutes(30))->first(['s.*', 'u.name']);
        abort_unless($row, 404);
        $targets = json_decode($row->recipients, true);
        $id = $request->user()->id;
        abort_unless(in_array($id, $targets['ids'], true) && $people->resolve($row->user_id, $targets)->contains($id), 404);
        $row->can_chat = app(Visibility::class)->friends($id, $row->user_id);
        $row->expires_at = Carbon::parse($row->created_at)->addMinutes(30)->getTimestampMs();
        unset($row->recipients);

        return response()->json($row)->header('Cache-Control','private, no-store');
    }
}
