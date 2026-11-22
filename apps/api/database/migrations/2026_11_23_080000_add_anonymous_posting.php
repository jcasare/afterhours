<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // author_id stays on every row so blocks, deletes, limits and moderation keep working.
        // Only the API layer hides it.
        Schema::table('posts', fn (Blueprint $t) => $t->boolean('is_anonymous')->default(false)->after('audience'));

        // Set once per person per post; every later comment by them under that post reuses it.
        Schema::table('comments', function (Blueprint $t) {
            $t->string('anon_alias', 40)->nullable()->after('author_id');
            $t->index(['post_id', 'author_id']);
        });

        // Notifications caused by anonymous content show this name instead of the actor's.
        Schema::table('activity_items', fn (Blueprint $t) => $t->string('actor_alias', 40)->nullable()->after('actors_count'));
    }

    public function down(): void
    {
        Schema::table('activity_items', fn (Blueprint $t) => $t->dropColumn('actor_alias'));
        Schema::table('comments', function (Blueprint $t) {
            $t->dropIndex(['post_id', 'author_id']);
            $t->dropColumn('anon_alias');
        });
        Schema::table('posts', fn (Blueprint $t) => $t->dropColumn('is_anonymous'));
    }
};
