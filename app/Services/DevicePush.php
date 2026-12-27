<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class DevicePush
{
    public function configured(): bool
    {
        return (bool) config('circle.push.publicKey') && (bool) config('circle.push.privateKey');
    }

    protected function client(string $type): WebPush
    {
        // Beberapa instalasi XAMPP tidak mendeteksi berkas konfigurasi OpenSSL miliknya.
        $config = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
        if (PHP_OS_FAMILY === 'Windows' && ! getenv('OPENSSL_CONF') && is_file($config)) {
            putenv('OPENSSL_CONF='.$config);
        }

        return new WebPush(['VAPID' => config('circle.push')], ['TTL' => 300, 'urgency' => $type === 'sos' ? 'high' : 'normal'], 5, ['allow_redirects' => false]);
    }

    public function deliver(int $recipient, int $notice, string $type): void
    {
        if (! $this->configured()) {
            return;
        }
        $devices = DB::table('push_devices')->where('user_id', $recipient)->get();
        if ($devices->isEmpty() || ! DB::table('user_notifications')->where('id', $notice)->whereNull('read_at')->exists()) {
            return;
        }
        // Hindari koordinat, isi pesan, dan alasan moderasi di layar kunci.
        $text = match ($type) {
            'sos' => 'Ada sinyal SOS. Buka CIRCLE untuk melihat detail.',
            'chat' => 'Ada pesan baru di percakapanmu.',
            'journey' => 'Ada pembaruan perjalanan.',
            default => 'Ada pemberitahuan baru untukmu.',
        };
        $payload = json_encode(['text' => $text, 'id' => $notice], JSON_THROW_ON_ERROR);
        foreach ($devices as $device) {
            try {
                $data = json_decode(Crypt::decryptString($device->subscription), true, flags: JSON_THROW_ON_ERROR);
                $subscription = Subscription::create([...$data, 'contentEncoding' => 'aes128gcm']);
                $client = $this->client($type);
                $report = $client->sendOneNotification($subscription, $payload);
                if ($report->isSubscriptionExpired()) {
                    DB::table('push_devices')->where('id', $device->id)->where('session_hash', $device->session_hash)->delete();
                } elseif (! $report->isSuccess()) {
                    logger()->warning('Push ditolak layanan perangkat', ['status' => $report->getResponse()?->getStatusCode()]);
                }
            } catch (Throwable $error) {
                // Kegagalan push tidak boleh menggagalkan pesan di kotak masuk.
                logger()->warning('Push tidak terkirim', ['error' => $error::class]);
            }
        }
    }
}
