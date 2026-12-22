<?php

namespace App\Console\Commands;

use App\Models\LabelPage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Brings the older training sets onto the Dataset page: the pages the models
 * train on besides the hand-labeled phone scans (2025 app scans labeled by
 * the OCR server, AngelinaDataset, DSBI) and the benchmarks they are tested
 * on. The folder is made by braille-mobile-model/scripts/old_sets_manifest.py:
 *
 *   <dir>/manifest.jsonl   one page a line: stem, source, origin, split, file,
 *                          width, height, cells [[x1, y1, x2, y2, pattern], ...] in pixels
 *   <dir>/<file>           the photos
 *
 * Photos are copied to storage/app/dataset/<source>/. Run it again any time:
 * pages already here keep their cells when someone has saved them since.
 */
class ImportOldSets extends Command
{
    protected $signature = 'labels:import-old {dir} {--dry-run : Count what would change, write nothing}';

    protected $description = 'Add the old training and test sets (2025 app scans, AngelinaDataset, DSBI) to the dataset';

    public function handle(): int
    {
        $dir = rtrim($this->argument('dir'), '/');
        $dry = (bool) $this->option('dry-run');
        if (! is_file("{$dir}/manifest.jsonl")) {
            $this->error("No manifest.jsonl in {$dir}");

            return self::FAILURE;
        }
        $counts = ['added' => 0, 'updated' => 0, 'kept' => 0, 'cells' => 0, 'bad' => 0];
        $seen = [];

        foreach (File::lines("{$dir}/manifest.jsonl") as $n => $line) {
            if (trim($line) === '') {
                continue;
            }
            $row = json_decode($line, true);
            $problem = $this->problem($row, $dir);
            if ($problem === null && isset($seen[$row['source'].'/'.$row['stem']])) {
                $problem = 'the same page twice';
            }
            if ($problem !== null) {
                $this->warn('line '.($n + 1).": {$problem}");
                $counts['bad']++;

                continue;
            }
            $seen[$row['source'].'/'.$row['stem']] = true;

            $cells = array_map(fn (array $c) => [
                round(max(0, (float) $c[0]), 1), round(max(0, (float) $c[1]), 1),
                round(min($row['width'], (float) $c[2]), 1), round(min($row['height'], (float) $c[3]), 1), (int) $c[4],
            ], $row['cells']);
            $counts['cells'] += count($cells);
            $path = 'dataset/'.$row['source'].'/'.self::fileName($row['stem']).'.jpg';

            $page = LabelPage::query()->where('source', $row['source'])->where('stem', $row['stem'])->first();
            // Fixed by hand on the labeling page since: leave the cells as they are now.
            $edited = $page && $page->admin_id !== null;
            $counts[$page ? ($edited ? 'kept' : 'updated') : 'added']++;
            if ($dry) {
                continue;
            }

            $target = storage_path('app/'.$path);
            if (! is_file($target) || filesize($target) !== filesize("{$dir}/{$row['file']}")) {
                File::ensureDirectoryExists(dirname($target));
                File::copy("{$dir}/{$row['file']}", $target);
            }
            $values = [
                'origin' => $row['origin'],
                'split' => $row['split'],
                'image_path' => $path,
                'width' => (int) $row['width'],
                'height' => (int) $row['height'],
            ];
            if (! $edited) {
                $values += ['cells' => json_encode($cells), 'status' => $row['source'] === 'app_2025' ? 'todo' : 'done', 'rotation' => 0, 'crop' => null, 'priority' => 0];
            }
            if ($page) {
                $page->update($values);
            } else {
                LabelPage::query()->create($values + ['source' => $row['source'], 'stem' => $row['stem'], 'tags' => [], 'seconds' => 0]);
            }
        }

        $this->info(($dry ? 'dry run: ' : '').json_encode($counts));

        return $counts['bad'] ? self::FAILURE : self::SUCCESS;
    }

    /** What is wrong with a manifest line, or null. */
    private function problem(mixed $row, string $dir): ?string
    {
        if (! is_array($row)) {
            return 'not JSON';
        }
        foreach (['stem', 'source', 'origin', 'split', 'file', 'width', 'height', 'cells'] as $key) {
            if (! isset($row[$key])) {
                return "no {$key}";
            }
        }
        if (! in_array($row['source'], LabelPage::SOURCES, true) || $row['source'] === 'phone') {
            return "unknown source {$row['source']}";
        }
        if (! in_array($row['split'], LabelPage::SPLITS, true)) {
            return "unknown split {$row['split']}";
        }
        if (str_contains($row['file'], '..') || ! is_file("{$dir}/{$row['file']}")) {
            return "no photo {$row['file']}";
        }
        if ((int) $row['width'] <= 0 || (int) $row['height'] <= 0 || ! is_array($row['cells'])) {
            return 'no size or cells';
        }
        foreach ($row['cells'] as $c) {
            if (! is_array($c) || count($c) !== 5 || $c[2] <= $c[0] || $c[3] <= $c[1] || $c[4] < 1 || $c[4] > 63) {
                return 'a bad cell '.json_encode($c);
            }
        }

        return null;
    }

    /** A file name safe on any disk and in a URL, unique per stem. */
    public static function fileName(string $stem): string
    {
        $safe = trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '_', $stem), '._');

        return $safe === $stem ? $stem : substr($safe, 0, 150).'_'.substr(md5($stem), 0, 8);
    }
}
