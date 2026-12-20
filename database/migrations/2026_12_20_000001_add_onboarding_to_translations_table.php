<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The scan a new user makes from onboarding's "Try it on your own page"
 * step (app 4.9.1). It does not count against the free scans; see
 * User::freeScansLeft and TranslationController::store.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('translations', function (Blueprint $table) {
            $table->boolean('onboarding')->default(false)->after('lang');
        });
    }

    public function down(): void
    {
        Schema::table('translations', function (Blueprint $table) {
            $table->dropColumn('onboarding');
        });
    }
};
