<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clubs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->string('handle', 30)->unique();
            $table->string('name', 60);
            $table->string('category', 20)->index();
            $table->text('description');
            $table->text('rules')->nullable();
            $table->foreignUlid('logo_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignUlid('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('join_policy', 10)->default('open');
            $table->string('status', 12)->default('pending');
            $table->text('review_note')->nullable();
            $table->foreignUlid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('members_count')->default(0);
            $table->timestamps();

            $table->index(['campus_id', 'status', 'members_count']);
        });

        Schema::create('club_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('club_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 10)->default('member');
            $table->timestamp('joined_at');

            $table->unique(['club_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('club_join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('club_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 10)->default('pending');
            $table->string('message', 280)->nullable();
            $table->foreignUlid('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['club_id', 'status']);
            $table->index(['user_id', 'club_id']);
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->foreignUlid('club_id')->nullable()->after('author_id')->constrained()->cascadeOnDelete();
            $table->index(['club_id', 'created_at']);
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->foreignUlid('club_id')->nullable()->unique()->constrained()->cascadeOnDelete();
        });

        Schema::table('notification_settings', fn (Blueprint $t) => $t->boolean('push_clubs')->default(true)->after('push_mentions'));
    }

    public function down(): void
    {
        Schema::table('notification_settings', fn (Blueprint $t) => $t->dropColumn('push_clubs'));
        Schema::table('conversations', fn (Blueprint $table) => $table->dropConstrainedForeignId('club_id'));
        Schema::table('posts', fn (Blueprint $table) => $table->dropConstrainedForeignId('club_id'));
        Schema::dropIfExists('club_join_requests');
        Schema::dropIfExists('club_memberships');
        Schema::dropIfExists('clubs');
    }
};
