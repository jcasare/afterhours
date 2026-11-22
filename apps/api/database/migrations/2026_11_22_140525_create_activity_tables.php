<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per unread group, e.g. "everyone who reacted to post X since you last looked".
        Schema::create('activity_items', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->nullableUlidMorphs('subject');
            $table->string('group_key', 120);
            $table->json('actor_ids');
            $table->unsignedInteger('actors_count')->default(1);
            $table->string('preview', 160)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'updated_at']);
            $table->index(['user_id', 'group_key', 'read_at']);
        });

        Schema::create('notification_settings', function (Blueprint $table) {
            $table->foreignUlid('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->boolean('push_reactions')->default(true);
            $table->boolean('push_comments')->default(true);
            $table->boolean('push_replies')->default(true);
            $table->boolean('push_follows')->default(true);
            $table->boolean('quiet_hours')->default(true);
            $table->unsignedTinyInteger('quiet_start')->default(22);
            $table->unsignedTinyInteger('quiet_end')->default(7);
            $table->timestamps();
        });

        Schema::table('user_devices', function (Blueprint $table) {
            $table->string('push_token')->nullable()->unique();
            $table->string('platform', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('user_devices', fn (Blueprint $t) => $t->dropColumn(['push_token', 'platform']));
        Schema::dropIfExists('notification_settings');
        Schema::dropIfExists('activity_items');
    }
};
