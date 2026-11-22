<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->string('kind', 10)->default('image');
            $table->unsignedInteger('duration_ms')->nullable();
            // Videos are transcoded in the background; images are ready on upload.
            $table->string('status', 12)->default('ready');
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('type', 10);
            $table->string('title', 60)->nullable();
            // Sorted pair of user ids for direct chats, so each pair has exactly one conversation.
            $table->string('direct_key', 60)->nullable()->unique();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('conversation_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 10)->default('member');
            $table->string('state', 12)->default('active');
            $table->ulid('last_read_message_id')->nullable();
            $table->timestamp('muted_until')->nullable();
            $table->timestamps();

            $table->unique(['conversation_id', 'user_id']);
            $table->index(['user_id', 'state']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('client_id', 40);
            $table->string('type', 10);
            $table->text('body')->nullable();
            $table->foreignUlid('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->ulid('reply_to_id')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();

            // Retries of the same send never create a second message.
            $table->unique(['sender_id', 'client_id']);
            $table->index(['conversation_id', 'id']);
        });

        Schema::create('message_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('message_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->timestamps();

            $table->unique(['message_id', 'user_id']);
        });

        Schema::table('notification_settings', function (Blueprint $table) {
            $table->boolean('push_messages')->default(true)->after('push_follows');
        });
    }

    public function down(): void
    {
        Schema::table('notification_settings', fn (Blueprint $t) => $t->dropColumn('push_messages'));
        Schema::dropIfExists('message_reactions');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversation_participants');
        Schema::dropIfExists('conversations');
        Schema::table('media', fn (Blueprint $t) => $t->dropColumn(['kind', 'duration_ms', 'status']));
    }
};
