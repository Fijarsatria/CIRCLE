<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->foreignId('reported_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['reporter_id', 'reported_user_id', 'state']);
        });

        Schema::table('blocks', fn (Blueprint $table) => $table->string('reason', 200)->nullable());

        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32);
            $table->string('title', 120);
            $table->string('message', 255);
            $table->text('reason')->nullable();
            $table->string('url')->nullable();
            $table->timestampTz('read_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['user_id', 'read_at', 'id']);
            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');

        Schema::table('blocks', fn (Blueprint $table) => $table->dropColumn('reason'));
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex(['reporter_id', 'reported_user_id', 'state']);
        });
        Schema::table('reports', fn (Blueprint $table) => $table->dropConstrainedForeignId('reported_user_id'));
    }
};
