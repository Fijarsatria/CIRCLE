<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 12)->default('user');
            $t->string('status', 12)->default('active');
            $t->string('visibility', 12)->default('private');
            $t->string('bio', 160)->default('');
        });
        Schema::create('circles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_id')->index()->constrained('users')->cascadeOnDelete();
            $t->string('name', 60);
            $t->string('description', 160)->default('');
            $t->timestampsTz();
        });
        Schema::create('circle_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('circle_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $t->string('state', 12)->default('invited');
            $t->timestampsTz();
            $t->unique(['circle_id', 'user_id']);
        });
        Schema::create('friendships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sender_id')->index()->constrained('users')->cascadeOnDelete();
            $t->foreignId('receiver_id')->index()->constrained('users')->cascadeOnDelete();
            $t->string('state', 12)->default('pending');
            $t->timestampsTz();
            $t->unique(['sender_id', 'receiver_id']);
        });
        Schema::create('blocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('blocked_id')->index()->constrained('users')->cascadeOnDelete();
            $t->unique(['user_id', 'blocked_id']);
        });
        Schema::create('moments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $t->foreignId('circle_id')->nullable()->index()->constrained()->nullOnDelete();
            $t->string('caption', 500);
            $t->string('image_path');
            $t->string('audience', 12)->default('friends');
            $t->string('place_name', 80)->nullable();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->string('status', 12)->default('published');
            $t->timestampsTz();
            $t->index(['audience', 'status', 'created_at']);
        });
        Schema::create('location_shares', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $t->foreignId('circle_id')->index()->constrained()->cascadeOnDelete();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->unsignedInteger('accuracy')->nullable();
            $t->string('state', 12)->default('active');
            $t->timestampTz('expires_at');
            $t->timestampTz('observed_at')->nullable();
            $t->timestampsTz();
            $t->unique(['user_id', 'circle_id']);
        });
        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sender_id')->index()->constrained('users')->cascadeOnDelete();
            $t->foreignId('receiver_id')->index()->constrained('users')->cascadeOnDelete();
            $t->string('body', 2000);
            $t->timestampsTz();
            $t->index(['sender_id', 'receiver_id', 'id']);
        });
        Schema::create('places', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('note', 160)->default('');
            $t->decimal('latitude', 10, 7);
            $t->decimal('longitude', 10, 7);
            $t->timestampsTz();
        });
        Schema::create('reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reporter_id')->index()->constrained('users')->cascadeOnDelete();
            $t->foreignId('moment_id')->nullable()->index()->constrained()->nullOnDelete();
            $t->string('reason', 200);
            $t->string('state', 12)->default('open');
            $t->text('resolution')->nullable();
            $t->timestampsTz();
            $t->index(['state', 'created_at']);
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $t->string('action', 40);
            $t->unsignedBigInteger('target_id');
            $t->text('reason');
            $t->timestampTz('created_at');
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'reports', 'places', 'messages', 'location_shares', 'moments', 'blocks', 'friendships', 'circle_members', 'circles'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('users',fn (Blueprint $t) => $t->dropColumn(['role', 'status', 'visibility', 'bio']));
    }
};
