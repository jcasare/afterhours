<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('two_step_enabled_at')->nullable();
            // Hashes only; the plain codes are shown to the student once.
            $table->json('two_step_backup_codes')->nullable();
        });

        Schema::create('user_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            // Random id the app generates once per install; stored hashed.
            $table->string('device_hash', 64);
            $table->string('name', 100);
            $table->timestamp('trusted_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'device_hash']);
        });

        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->foreignId('user_device_id')->nullable()->constrained('user_devices')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('personal_access_tokens', fn (Blueprint $t) => $t->dropConstrainedForeignId('user_device_id'));
        Schema::dropIfExists('user_devices');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['two_step_enabled_at', 'two_step_backup_codes']));
    }
};
