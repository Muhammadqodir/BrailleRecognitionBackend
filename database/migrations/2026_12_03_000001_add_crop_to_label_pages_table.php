<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The part of the photo the labeler kept, [x1, y1, x2, y2] in the turned
     * photo's pixels (the cells' frame); null = the whole photo. The export
     * cuts the image to it, so the table and other background around the
     * sheet never reach training as unlabeled "not a cell" area.
     */
    public function up(): void
    {
        Schema::table('label_pages', function (Blueprint $table) {
            $table->json('crop')->nullable()->after('rotation');
        });
    }

    public function down(): void
    {
        Schema::table('label_pages', function (Blueprint $table) {
            $table->dropColumn('crop');
        });
    }
};
