<?php

namespace App\Console\Commands;

use App\Models\LabelPage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Writes the labeled pages out for training, in the layout of the
 * braille-mobile-model detector set (YOLO labels, one class, plus a
 * patterns.json per page for the dot classifier):
 *
 *   <dir>/det/{images,labels,patterns}/{train,val}/<stem>.*
 *   <dir>/bench/human_test/{images,patterns}/<stem>.*   test-split pages, never trained on
 *
 * With --old it writes the old sets instead, in the same layout under their
 * own stems (what det_keep.zip and bench.zip held, with any fixes made since
 * on the labeling page): old_train and old_val pages into det/{train,val},
 * each benchmark into bench/<its name>.
 */
class ExportLabels extends Command
{
    protected $signature = 'labels:export {dir} {--old : Export the old sets (2025 app scans, AngelinaDataset, DSBI) instead of the hand-labeled pages}';

    protected $description = 'Export the labeled pages as a training set and a test benchmark';

    public function handle(): int
    {
        $dir = rtrim($this->argument('dir'), '/');
        $old = (bool) $this->option('old');
        $counts = ['train' => 0, 'val' => 0, 'test' => 0, 'cells' => 0, 'no_photo' => 0];

        LabelPage::query()->where('status', 'done')
            ->when($old, fn ($q) => $q->where('source', '!=', 'phone'), fn ($q) => $q->where('source', 'phone'))
            ->with('translation:id,user_id,input_file,result_json')->chunkById(100, function ($pages) use ($dir, $old, &$counts) {
            foreach ($pages as $page) {
                $file = $page->photoFile();
                if (! $file) {
                    $counts['no_photo']++;

                    continue;
                }
                // Cells are in the frame the phone recognised, turned as the labeler turned it; the file is the same picture.
                [$width, $height] = $page->photoSize();
                $rotation = $page->rotation ?? 0;
                [$width, $height] = LabelPage::frame($width, $height, $rotation);
                $stem = $old ? $page->stem : 'hl_'.pathinfo($file, PATHINFO_FILENAME);
                $cells = $page->cellList();
                // A cropped page is exported as the kept part only, its cells moved into it.
                $crop = $page->crop;
                if ($crop) {
                    $crop = [max(0, (int) $crop[0]), max(0, (int) $crop[1]), min((int) $width, (int) $crop[2]), min((int) $height, (int) $crop[3])];
                    $cells = array_values(array_map(fn (array $c) => [
                        max(0, $c[0] - $crop[0]), max(0, $c[1] - $crop[1]),
                        min($crop[2], $c[2]) - $crop[0], min($crop[3], $c[3]) - $crop[1], $c[4],
                    ], array_filter($cells, fn (array $c) => LabelPage::inCrop($c, $crop))));
                    [$width, $height] = [$crop[2] - $crop[0], $crop[3] - $crop[1]];
                }

                $boxes = array_map(fn (array $c) => [
                    round(($c[0] + $c[2]) / 2 / $width, 6), round(($c[1] + $c[3]) / 2 / $height, 6),
                    round(($c[2] - $c[0]) / $width, 6), round(($c[3] - $c[1]) / $height, 6),
                ], $cells);
                $patterns = [
                    'schemaVersion' => 1, 'stem' => $stem, 'source' => $old ? $page->source : 'human', 'image_size' => [$width, $height], 'tags' => $page->tagList(),
                    'cells' => array_map(fn (array $box, array $c) => ['box' => $box, 'pattern' => (int) $c[4]], $boxes, $cells),
                ];

                if ($page->split === 'test') {
                    $base = "{$dir}/bench/".($old ? $page->origin : 'human_test');
                    $split = null;
                } elseif ($old) {
                    $split = $page->split === 'val' ? 'val' : 'train';
                    $base = "{$dir}/det";
                } else {
                    // A few people's pages held out to pick the best epoch on.
                    $user = $page->translation->user_id;
                    $split = $user !== null && crc32('val'.$user) % 20 === 0 ? 'val' : 'train';
                    $base = "{$dir}/det";
                }
                $sub = $split ? "/{$split}" : '';
                foreach (['images', 'patterns'] + ($split ? [2 => 'labels'] : []) as $kind) {
                    File::ensureDirectoryExists("{$base}/{$kind}{$sub}");
                }

                $this->writeImage($file, "{$base}/images{$sub}/{$stem}.jpg", $rotation, $crop);
                File::put("{$base}/patterns{$sub}/{$stem}.patterns.json", json_encode($patterns));
                if ($split) {
                    File::put("{$base}/labels{$sub}/{$stem}.txt", implode('', array_map(fn ($b) => "0 {$b[0]} {$b[1]} {$b[2]} {$b[3]}\n", $boxes)));
                }

                $counts[$split ?? 'test']++;
                $counts['cells'] += count($cells);
            }
        });

        $this->info(json_encode($counts));

        return self::SUCCESS;
    }

    /**
     * Copies the photo, turned clockwise by $rotation degrees when the labeler
     * turned it, then cut to $crop ([x1, y1, x2, y2] of the turned photo).
     *
     * @param  list<int>|null  $crop
     */
    private function writeImage(string $from, string $to, int $rotation, ?array $crop = null): void
    {
        if ($rotation === 0 && ! $crop) {
            File::copy($from, $to);

            return;
        }
        $image = imagecreatefromstring((string) File::get($from));
        if ($image === false) {
            throw new \RuntimeException("Cannot read {$from}");
        }
        if ($rotation !== 0) {
            // GD turns counter-clockwise.
            $image = imagerotate($image, 360 - $rotation, 0);
        }
        if ($crop) {
            $image = imagecrop($image, ['x' => $crop[0], 'y' => $crop[1], 'width' => $crop[2] - $crop[0], 'height' => $crop[3] - $crop[1]]);
        }
        imagejpeg($image, $to, 95);
    }
}
