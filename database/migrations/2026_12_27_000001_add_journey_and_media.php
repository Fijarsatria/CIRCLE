<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('location_shares', function (Blueprint $t) {
            $t->json('trip')->nullable();
            $t->boolean('notify_stop')->default(false);
        });
        Schema::table('messages', fn (Blueprint $t) => $t->string('photo_path')->nullable());
        Schema::table('places', function (Blueprint $t) {
            $t->string('media_path')->nullable();
            $t->foreignId('venue_id')->nullable()->constrained()->nullOnDelete();
            $t->json('alerts')->nullable();
            $t->json('boundary')->nullable();
            $t->timestamp('last_visit')->nullable();
        });
        Schema::table('venue_ratings', function (Blueprint $t) {
            $t->text('review')->nullable();
            $t->string('photo_path')->nullable();
        });
        Schema::create('safety_signals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->json('recipients');
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('safety_signals');
        Schema::table('venue_ratings', fn (Blueprint $t) => $t->dropColumn(['review', 'photo_path']));
        Schema::table('places', function (Blueprint $t) {
            $t->dropConstrainedForeignId('venue_id');
            $t->dropColumn(['media_path', 'alerts', 'boundary', 'last_visit']);
        });
        Schema::table('messages', fn (Blueprint $t) => $t->dropColumn('photo_path'));
        Schema::table('location_shares', fn (Blueprint $t) => $t->dropColumn(['trip', 'notify_stop']));
    }
};
