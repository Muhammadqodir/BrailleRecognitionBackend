<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| The website's photo translator. web_scans: one row per try, for the limits
| and the dashboard; never the photo, its text or a plain address.
| web_scan_stats: how often something happened on a day, nothing about whom.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_scans', function (Blueprint $table) {
            $table->id();
            $table->char('visitor', 40)->nullable();
            $table->char('ip_hash', 40);
            $table->string('status', 10); // pending, ok (counted), unclear, failed, refused
            $table->string('reason', 16)->nullable();
            $table->string('locale', 8);
            $table->string('lang', 8)->nullable();
            $table->unsignedSmallInteger('cells')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['visitor', 'status', 'created_at']);
            $table->index(['ip_hash', 'status', 'created_at']);
        });

        Schema::create('web_scan_stats', function (Blueprint $table) {
            $table->date('day');
            $table->string('name', 16); // view, limit, store
            $table->string('detail', 24)->default('');
            $table->unsignedInteger('count')->default(0);
            $table->primary(['day', 'name', 'detail']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_scan_stats');
        Schema::dropIfExists('web_scans');
    }
};
