<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL dapat menyimpan tiga tabel pertama saat pembuatan friend_shares gagal.
        if (! Schema::hasTable('communities')) {
            Schema::create('communities', function (Blueprint $t) {
                $t->id();
                $t->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
                $t->string('name', 60)->unique();
                $t->string('description', 240);
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('community_members')) {
            Schema::create('community_members', function (Blueprint $t) {
                $t->foreignId('community_id')->constrained()->cascadeOnDelete();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->timestamp('joined_at');
                $t->primary(['community_id', 'user_id']);
            });
        }
        if (! Schema::hasTable('room_messages')) {
            Schema::create('room_messages', function (Blueprint $t) {
                $t->id();
                $t->foreignId('circle_id')->nullable()->constrained()->cascadeOnDelete();
                $t->foreignId('community_id')->nullable()->constrained()->cascadeOnDelete();
                $t->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
                $t->text('body');
                $t->string('photo_path')->nullable();
                $t->foreignId('reply_to')->nullable()->constrained('room_messages')->nullOnDelete();
                $t->timestamps();
                $t->index(['circle_id', 'id']);
                $t->index(['community_id', 'id']);
            });
        }
        Schema::create('friend_shares', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('friend_id')->constrained('users')->cascadeOnDelete();
            $t->uuid('live_token')->index();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->unsignedInteger('accuracy')->nullable();
            $t->timestamp('observed_at')->nullable();
            // DATETIME tetap wajib diisi tanpa default implisit TIMESTAMP kedua pada MariaDB.
            $t->dateTime('expires_at')->index();
            $t->boolean('notify_stop')->default(false);
            $t->longText('trip')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'friend_id']);
        });
    }

    public function down(): void
    {
        foreach (['friend_shares', 'room_messages', 'community_members', 'communities'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
