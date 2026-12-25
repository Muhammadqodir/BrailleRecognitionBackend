<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The searches tools/rank-tracker/ranks.py checks each day, edited from the
     * dashboard card. Starts with the list the script had built in. Removing a
     * keyword leaves its past positions in `store_ranks`.
     */
    public function up(): void
    {
        Schema::create('store_rank_keywords', function (Blueprint $table) {
            $table->id();
            $table->string('country', 2);
            $table->string('keyword', 64);
            $table->timestamps();

            $table->unique(['country', 'keyword']);
        });

        $core = ['braille', 'braille translator', 'braille scanner', 'braille reader', 'braille to english'];
        $lists = [
            'us' => [
                'braille', 'braille translator', 'braille translate', 'translate braille', 'braille scanner',
                'braille reader', 'braille ai', 'braille recognition', 'read braille', 'braille to english',
                'braille to text', 'text to braille', 'english to braille', 'braille converter', 'braille decoder',
                'braille camera', 'braille ocr', 'scan braille', 'braille app', 'braille alphabet',
                'learn braille', 'braille keyboard', 'blind',
            ],
            'gb' => $core,
            'ca' => $core,
            'au' => $core,
            'in' => $core,
        ];

        // The day the daily checks began: a keyword counts in the average from
        // the day it joined the list.
        $now = '2026-12-19 00:00:00';
        foreach ($lists as $country => $keywords) {
            DB::table('store_rank_keywords')->insert(array_map(fn ($keyword) => [
                'country' => $country,
                'keyword' => $keyword,
                'created_at' => $now,
                'updated_at' => $now,
            ], $keywords));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('store_rank_keywords');
    }
};
