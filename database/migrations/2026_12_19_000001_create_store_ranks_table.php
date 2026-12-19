<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Our position in store search, one row per day, store, country and
     * keyword. Posted daily by tools/rank-tracker/ranks.py from a US server.
     * `rank` is null when we are not in the results it read; `top` holds the
     * first ten apps (id + name) so a drop can be traced to who passed us.
     */
    public function up(): void
    {
        Schema::create('store_ranks', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('store', 16);
            $table->string('country', 2);
            $table->string('keyword', 64);
            $table->unsignedSmallInteger('rank')->nullable();
            // web = the store's own search page, api = iTunes Search API.
            $table->string('source', 16);
            $table->json('top')->nullable();
            $table->timestamp('checked_at')->nullable();

            $table->unique(['date', 'store', 'country', 'keyword'], 'store_ranks_unique');
            $table->index(['country', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_ranks');
    }
};
