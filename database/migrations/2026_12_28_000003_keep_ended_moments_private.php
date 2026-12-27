<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Unggahan pengguna yang sudah berakhir dengan aturan lama jangan tampil ulang di peta.
        // Berkas lama tidak ikut pembersihan otomatis yang baru diaktifkan.
        DB::table('moments')->where('status', 'published')->where('created_at', '<=', now()->subHour())
            ->where('image_path', 'not like', 'demo/%')->update(['status' => 'expired']);
    }

    public function down(): void
    {
        // Membuka kembali konten kedaluwarsa akan mengubah pilihan privasi pemilik.
    }
};
