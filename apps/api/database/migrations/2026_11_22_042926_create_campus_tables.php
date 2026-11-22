<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campuses', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('slug', 40)->unique();
            $table->string('name');
            $table->string('short_name', 30);
            $table->string('city', 80);
            $table->char('country', 2)->default('GH');
            $table->string('timezone', 40)->default('Africa/Accra');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('campus_email_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->string('domain')->unique();
            $table->timestamps();
        });

        Schema::create('campus_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->string('campus_email')->nullable()->unique();
            $table->timestamp('verified_at')->nullable();
            $table->boolean('is_primary')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'campus_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campus_memberships');
        Schema::dropIfExists('campus_email_domains');
        Schema::dropIfExists('campuses');
    }
};
