<?php

namespace App\Http\Controllers;

use App\Services\DevicePush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class PushDeviceController extends Controller
{
    // Terima endpoint layanan push browser saja. Jangan mengirim request ke alamat bebas dari klien.
    public function store(Request $request, DevicePush $push)
    {
        abort_unless($push->configured(), 503, 'Notifikasi perangkat belum tersedia di server.');
        $device = $request->validate([
            'endpoint' => ['required', 'string', 'max:2048', 'url:https', 'regex:~^https://(?:fcm\.googleapis\.com|(?:[a-z0-9-]+\.)*push\.services\.mozilla\.com|(?:[a-z0-9-]+\.)*push\.apple\.com|(?:[a-z0-9-]+\.)*notify\.windows\.com)/[a-zA-Z0-9_./=+?:%&-]+$~D'],
            'keys' => ['required', 'array:p256dh,auth'],
            'keys.p256dh' => ['required', 'regex:/^B[A-Za-z0-9_-]{86}$/D'],
            'keys.auth' => ['required', 'regex:/^[A-Za-z0-9_-]{22}$/D'],
        ]);
        DB::table('push_devices')->upsert([[
            'endpoint_hash' => hash('sha256', $device['endpoint']),
            'user_id' => $request->user()->id,
            'session_hash' => hash('sha256', $request->session()->getId()),
            'subscription' => Crypt::encryptString(json_encode($device, JSON_THROW_ON_ERROR)),
            'created_at' => now(), 'updated_at' => now(),
        ]], ['endpoint_hash'], ['user_id', 'session_hash', 'subscription', 'updated_at']);

        $request->session()->put('push_linked', true);

        return response()->json(['message' => 'Notifikasi perangkat aktif.']);
    }

    public function destroy(Request $request)
    {
        DB::table('push_devices')->where('user_id', $request->user()->id)
            ->where('session_hash', hash('sha256', $request->session()->getId()))->delete();
        $request->session()->forget('push_linked');

        return response()->noContent();
    }
}
