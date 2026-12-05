<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('location_shares', function (Blueprint $table) {
            // PIC Fijar: hubungkan sesi live ke tab yang memperoleh persetujuan.
            $table->uuid('live_token')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('location_shares', fn (Blueprint $table) => $table->dropColumn('live_token'));
    }
};
