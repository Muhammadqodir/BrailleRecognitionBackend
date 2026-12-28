<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;

/** Makes the small pictures of scans that have none yet; without it each is made the first time a list shows it. */
class MakeScanThumbs extends Command
{
    protected $signature = 'scans:thumbs {--limit=0 : Stop after this many (0 = all)}';

    protected $description = 'Make the small pictures the admin lists show for scans kept on this server';

    public function handle(): int
    {
        $limit = (int) $this->option('limit');
        [$made, $failed] = [0, 0];

        Translation::query()
            ->select(['id', 'input_file'])
            ->where('input_file', 'like', Translation::SCAN_DIR.'/%')
            ->lazyByIdDesc(200)
            ->each(function (Translation $translation) use ($limit, &$made, &$failed) {
                if ($translation->hasThumb()) {
                    return true;
                }
                $translation->thumbFile() === null ? $failed++ : $made++;

                return $limit === 0 || $made < $limit;
            });

        $this->info("Made {$made}, could not make {$failed}.");

        return self::SUCCESS;
    }
}
