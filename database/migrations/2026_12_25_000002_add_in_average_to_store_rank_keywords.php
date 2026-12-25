<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** False = still checked daily, but left out of the card's average chart. */
    public function up(): void
    {
        Schema::table('store_rank_keywords', function (Blueprint $table) {
            $table->boolean('in_average')->default(true)->after('keyword');
        });
    }

    public function down(): void
    {
        Schema::table('store_rank_keywords', function (Blueprint $table) {
            $table->dropColumn('in_average');
        });
    }
};
