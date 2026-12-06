<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('avatar_path')->nullable());
        Schema::table('circles', fn (Blueprint $table) => $table->string('accent', 16)->nullable());
        Schema::table('moments', fn (Blueprint $table) => $table->string('media_type', 8)->default('image'));

        Schema::create('moment_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('moment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('body', 500);
            $table->timestampsTz();
            $table->index(['moment_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moment_comments');
        Schema::table('moments', fn (Blueprint $table) => $table->dropColumn('media_type'));
        Schema::table('circles', fn (Blueprint $table) => $table->dropColumn('accent'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('avatar_path'));
    }
};
