<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venues', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_id')->nullable()->constrained('users')->cascadeOnDelete();
            $t->string('slug')->nullable()->unique();
            $t->string('name', 80);
            $t->string('address');
            $t->decimal('latitude', 10, 7);
            $t->decimal('longitude', 10, 7);
            $t->string('category', 40)->index();
            $t->boolean('is_business')->default(false);
            $t->text('photo_url')->nullable();
            $t->string('photo_path')->nullable();
            $t->text('credit_url')->nullable();
            $t->text('source_url')->nullable();
            $t->string('status', 16)->default('pending')->index();
            $t->timestamps();
        });
        Schema::create('venue_ratings', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('stars');
            $t->timestamps();
            $t->primary(['user_id', 'venue_id']);
        });
        Schema::table('moments', fn (Blueprint $t) => $t->foreignId('venue_id')->nullable()->constrained()->nullOnDelete());
        Schema::table('messages', function (Blueprint $t) {
            $t->foreignId('moment_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('reply_to')->nullable()->constrained('messages')->nullOnDelete();
        });
        Schema::table('moment_comments', fn (Blueprint $t) => $t->foreignId('reply_to')->nullable()->constrained('moment_comments')->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('moment_comments', fn (Blueprint $t) => $t->dropConstrainedForeignId('reply_to'));
        Schema::table('messages', function (Blueprint $t) {
            $t->dropConstrainedForeignId('reply_to');
            $t->dropConstrainedForeignId('moment_id');
        });
        Schema::table('moments', fn (Blueprint $t) => $t->dropConstrainedForeignId('venue_id'));
        Schema::dropIfExists('venue_ratings');
        Schema::dropIfExists('venues');
    }
};
