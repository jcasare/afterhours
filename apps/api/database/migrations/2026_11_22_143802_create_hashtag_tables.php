<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hashtags', function (Blueprint $table) {
            $table->id();
            // Lowercase key; `display` keeps the casing of first use, e.g. #KNUSTFresher.
            $table->string('tag', 40)->unique();
            $table->string('display', 40);
            $table->unsignedInteger('posts_count')->default(0);
            $table->boolean('is_hidden')->default(false);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('post_hashtag', function (Blueprint $table) {
            $table->foreignUlid('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hashtag_id')->constrained()->cascadeOnDelete();
            // Denormalised so trending per campus is one indexed range scan.
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->primary(['post_id', 'hashtag_id']);
            $table->index(['campus_id', 'created_at']);
            $table->index(['hashtag_id', 'created_at']);
        });

        Schema::create('mentions', function (Blueprint $table) {
            $table->id();
            $table->ulidMorphs('subject');
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['subject_type', 'subject_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mentions');
        Schema::dropIfExists('post_hashtag');
        Schema::dropIfExists('hashtags');
    }
};
