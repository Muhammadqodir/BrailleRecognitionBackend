<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The phone an account was last used on, as a hash the app sends.
 *
 * install_id is minted fresh on every install, so deleting and reinstalling
 * the app used to mint a new anonymous account with a fresh set of free
 * scans. device_id survives that: it comes from the iOS Keychain or Android's
 * ANDROID_ID, which outlive the app. Free scans are counted per device_id, and
 * a reinstall gets its anonymous account back.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('device_id', 64)->nullable()->after('install_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['device_id']);
            $table->dropColumn('device_id');
        });
    }
};
