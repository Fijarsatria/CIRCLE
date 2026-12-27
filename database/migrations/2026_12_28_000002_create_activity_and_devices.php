<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Riwayat pribadi tidak menyimpan media, caption, nama tempat atau koordinat.
        Schema::create('moment_history', function (Blueprint $table) {
            $table->unsignedBigInteger('moment_id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('media_type', 16);
            $table->string('audience', 16);
            $table->timestamp('created_at');
            $table->index(['user_id', 'created_at']);
        });
        Schema::create('push_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('endpoint_hash', 64)->unique();
            $table->char('session_hash', 64)->index();
            $table->text('subscription');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_devices');
        Schema::dropIfExists('moment_history');
    }
};
