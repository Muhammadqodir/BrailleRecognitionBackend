<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Firebase Cloud Messaging tokens, one row per app install.
 *
 * A token belongs to an install, not an account: signing in moves it to the
 * new account (the app posts it again), so it is unique on its own. `allowed`
 * is whether the person let the app show notifications; a token without that
 * permission still exists, but iOS and Android 13+ would not show a push.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token', 512)->unique();
            $table->string('platform', 16);
            $table->boolean('allowed')->default(false);
            $table->string('locale', 16)->nullable();
            $table->string('app_version', 32)->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();
            $table->index(['allowed', 'platform']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_tokens');
    }
};
