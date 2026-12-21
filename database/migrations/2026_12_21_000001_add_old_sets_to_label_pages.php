<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The old training sets join the labeling queue's table, so the Dataset page
 * shows everything the models train and are tested on: the hand-labeled
 * phone scans (source "phone", one per translation) and the pages of the
 * older sets (2025 app scans labeled by the OCR server, AngelinaDataset,
 * DSBI), which have no translation, only a photo of their own under
 * storage/app/<image_path>.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('label_pages', function (Blueprint $table) {
            $table->unsignedBigInteger('translation_id')->nullable()->change();
            // phone | app_2025 | angelina | dsbi, see LabelPage::SOURCES
            $table->string('source', 16)->default('phone')->after('translation_id')->index();
            // Which set an old page came from: old_train, old_val, or a benchmark's name.
            $table->string('origin', 48)->nullable()->after('source');
            // The page's file name in that set, without the extension.
            $table->string('stem', 191)->nullable()->after('origin');
            $table->string('image_path')->nullable()->after('stem');
            $table->unsignedInteger('width')->nullable()->after('image_path');
            $table->unsignedInteger('height')->nullable()->after('width');
            $table->unique(['source', 'stem']);
        });
    }

    public function down(): void
    {
        DB::table('label_pages')->whereNull('translation_id')->delete();
        Schema::table('label_pages', function (Blueprint $table) {
            $table->dropUnique(['source', 'stem']);
            $table->dropIndex(['source']);
            $table->dropColumn(['source', 'origin', 'stem', 'image_path', 'width', 'height']);
            $table->unsignedBigInteger('translation_id')->nullable(false)->change();
        });
    }
};
