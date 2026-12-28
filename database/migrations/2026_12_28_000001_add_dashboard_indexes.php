<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Indexes for the admin dashboard: a period's scans, its active installs, and users per country. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('translations', function (Blueprint $table) {
            $table->index('created_at');
        });
        Schema::table('analytics_events', function (Blueprint $table) {
            // Both cover their queries, so the rows (with their JSON) are not read.
            $table->index(['created_at', 'install_id']);
            $table->index(['install_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::table('analytics_events', function (Blueprint $table) {
            $table->dropIndex(['install_id', 'locale']);
            $table->dropIndex(['created_at', 'install_id']);
        });
        Schema::table('translations', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });
    }
};
