<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // php artisan migrate menambahkan token tanpa menghapus baris yang sudah ada.
    public function up(): void
    {
        Schema::table('location_shares', function (Blueprint $table) {
            // PIC Fijar (FR06). Token dibuat oleh startShare() dan diperiksa pada kiriman live.
            // Kolom nullable agar sesi berbatas durasi dan data lama tetap dapat dibaca.
            $table->uuid('live_token')->nullable();
        });
    }

    // Rollback membalik perubahan skema dengan menghapus kolom yang ditambahkan.
    public function down(): void
    {
        Schema::table('location_shares', fn (Blueprint $table) => $table->dropColumn('live_token'));
    }
};
