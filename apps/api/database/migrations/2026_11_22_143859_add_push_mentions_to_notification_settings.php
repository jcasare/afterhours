<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_settings', fn (Blueprint $t) => $t->boolean('push_mentions')->default(true)->after('push_follows'));
    }

    public function down(): void
    {
        Schema::table('notification_settings', fn (Blueprint $t) => $t->dropColumn('push_mentions'));
    }
};
