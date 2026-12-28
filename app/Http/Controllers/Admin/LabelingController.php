<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LabelPage;
use App\Support\BrailleReader;
use App\Support\LabelQueue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Hand-labeling phone scans for the next detector and dot classifier: the
 * page starts from the phone's own cells, suggests what the OCR host found
 * that the phone did not, and the admin corrects it. When DETECTOR is
 * installed, the admin can have a newer model read the page in the browser.
 */
class LabelingController extends Controller
{
    /** Where the dot classifier the page runs in the browser lives (not in git: the repo is public). */
    public const CLASSIFIER = 'app/labeling/dot_classifier.onnx';

    /** A newer cell detector than the phone's: when installed, the page offers to read a photo again with it. */
    public const DETECTOR = 'app/labeling/detector.onnx';

    /** The reading language an old set's page opens with. */
    private const OLD_LANGS = ['angelina' => 'RU', 'app_2025' => 'RU', 'dsbi' => 'EN'];

    public function index(Request $request): Response
    {
        $review = $request->boolean('review') ? $this->review($request) : null;
        $start = $review
            ? (in_array($request->integer('page'), $review['ids'], true) ? $request->integer('page') : $review['start'])
            : ($request->integer('page') ?: $this->nextId());
        // Opened with Tune from the translations list: go back there once the page is saved.
        $return = $request->string('return')->value();

        return Inertia::render('labeling', [
            'startId' => $start,
            'returnUrl' => ! $review && $start && TranslationController::isListUrl($return) ? $return : null,
            'review' => $review,
            'stats' => $this->stats(),
            'skipReasons' => LabelPage::SKIP_REASONS,
            'tagNames' => LabelPage::TAGS,
            'langs' => TranslationController::READABLE_LANGS,
            'classifierUrl' => $this->modelUrl(self::CLASSIFIER, 'admin.labeling.classifier'),
            'detectorUrl' => $this->modelUrl(self::DETECTOR, 'admin.labeling.detector'),
            'readerInstalled' => BrailleReader::installed(),
        ]);
    }

    /**
     * Opened with Review from the Dataset page: the pages its filters pick,
     * in its order, fixed when the review starts (saving a page moves it in
     * the table's order, not in the review's). It starts at the first page
     * nobody has checked yet, so a review picks up where the last one
     * stopped; `checked` are the ones already saved or skipped.
     *
     * @return array{ids: list<int>, checked: list<int>, start: int|null, query: string, returnUrl: string}
     */
    private function review(Request $request): array
    {
        [$query, $filters] = DatasetController::filtered($request);
        $params = array_filter($filters, fn ($v) => $v !== null && $v !== []);
        $rows = $query->toBase()->get(['id', 'labeled_at']);
        $ids = $rows->map(fn ($r) => (int) $r->id)->all();
        $checked = $rows->whereNotNull('labeled_at')->map(fn ($r) => (int) $r->id)->values()->all();
        $unchecked = $rows->firstWhere('labeled_at', null);

        return [
            'ids' => $ids,
            'checked' => $checked,
            'start' => $unchecked ? (int) $unchecked->id : ($ids[0] ?? null),
            // To keep the review across a reload.
            'query' => http_build_query([...$params, 'review' => 1]),
            'returnUrl' => route('admin.dataset', $params),
        ];
    }

    public function show(LabelPage $labelPage): JsonResponse
    {
        $translation = $labelPage->translation;
        [$width, $height] = $labelPage->photoSize();
        $model = $translation ? LabelQueue::modelCells($translation)[0] : [];
        $meta = $translation ? json_decode((string) $translation->result_json, true) : null;

        return response()->json(['data' => [
            'id' => $labelPage->id,
            'translation_id' => $translation?->id,
            'source' => $labelPage->source ?? 'phone',
            'origin' => $labelPage->origin,
            'stem' => $labelPage->stem,
            'photo_url' => $labelPage->photoUrl(),
            'width' => $width,
            'height' => $height,
            'split' => $labelPage->split,
            'status' => $labelPage->status,
            'skip_reason' => $labelPage->skip_reason,
            'tags' => $labelPage->tagList(),
            // Clockwise; saved cells are in the turned photo, model cells and suggestions are not.
            'rotation' => $labelPage->rotation ?? 0,
            // [x1, y1, x2, y2] kept of the turned photo, null = all of it.
            'crop' => $labelPage->crop,
            'priority' => $labelPage->priority,
            'issues' => $labelPage->issues,
            // [x1, y1, x2, y2, pattern, detector score, dot margin]; none for an old page
            'model_cells' => $model,
            // [x1, y1, x2, y2, pattern, score]
            'suggestions' => $labelPage->suggestionList(),
            // [x1, y1, x2, y2, pattern], null until saved; an old page's come with it
            'cells' => $labelPage->cells === null ? null : $labelPage->cellList(),
            'lang' => is_array($meta) && ($meta['lang_guess']['best'] ?? null) ? $meta['lang_guess']['best'] : ($translation?->lang ?? self::OLD_LANGS[$labelPage->source] ?? 'EN'),
            'text' => $translation?->result,
            'labeled_at' => $labelPage->labeled_at,
            'labeled_by' => $labelPage->admin?->name,
            'seconds' => $labelPage->seconds,
            'prev_id' => $this->prevId($labelPage),
        ]]);
    }

    /** An old page's photo (phone scans' photos are public files). */
    public function photo(LabelPage $labelPage): BinaryFileResponse
    {
        abort_unless($labelPage->isOld() && ($file = $labelPage->photoFile()), 404);

        return response()->file($file, ['Cache-Control' => 'private, max-age=604800']);
    }

    /** The page as it is trained on (turned and cropped), small enough for the Dataset page's photo grid. */
    public function thumb(Request $request, LabelPage $labelPage): BinaryFileResponse
    {
        $file = $labelPage->thumbFile($request->boolean('small'));
        abort_unless($file !== null, 404);

        return response()->file($file, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=604800']);
    }

    public function save(Request $request, LabelPage $labelPage): JsonResponse
    {
        [$width, $height] = $labelPage->photoSize();
        // Cells come in the turned photo's pixels.
        $rotation = in_array((int) $request->input('rotation'), LabelPage::ROTATIONS, true) ? (int) $request->input('rotation') : 0;
        [$width, $height] = LabelPage::frame($width, $height, $rotation);

        $data = $request->validate([
            'rotation' => ['nullable', 'integer', Rule::in(LabelPage::ROTATIONS)],
            'crop' => ['nullable', 'array', 'size:4'],
            'crop.0' => ['numeric', 'min:0', "max:{$width}"],
            'crop.1' => ['numeric', 'min:0', "max:{$height}"],
            'crop.2' => ['numeric', 'gt:crop.0', "max:{$width}"],
            'crop.3' => ['numeric', 'gt:crop.1', "max:{$height}"],
            'cells' => ['present', 'array', 'max:3000'],
            'cells.*' => ['array', 'size:5'],
            'cells.*.0' => ['numeric', 'min:-2', "max:{$width}"],
            'cells.*.1' => ['numeric', 'min:-2', "max:{$height}"],
            'cells.*.2' => ['numeric', 'gt:cells.*.0', 'max:'.($width + 2)],
            'cells.*.3' => ['numeric', 'gt:cells.*.1', 'max:'.($height + 2)],
            'cells.*.4' => ['integer', 'min:1', 'max:63'],
            'edits' => ['nullable', 'array'],
            'edits.*' => ['integer', 'min:0'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', Rule::in(LabelPage::TAGS)],
            'seconds' => ['nullable', 'integer', 'min:0', 'max:7200'],
        ]);

        // A crop of (nearly) the whole photo is no crop; cells outside the kept part are background.
        $crop = isset($data['crop']) ? array_map(fn ($v) => (int) round((float) $v), $data['crop']) : null;
        if ($crop && $crop[0] <= 1 && $crop[1] <= 1 && $crop[2] >= $width - 1 && $crop[3] >= $height - 1) {
            $crop = null;
        }
        $cells = array_values(array_filter($data['cells'], fn (array $c) => LabelPage::inCrop($c, $crop)));

        $labelPage->update([
            'cells' => json_encode(array_map(fn (array $c) => [
                round(max(0, (float) $c[0]), 1), round(max(0, (float) $c[1]), 1),
                round(min($width, (float) $c[2]), 1), round(min($height, (float) $c[3]), 1), (int) $c[4],
            ], $cells)),
            'crop' => $crop,
            'edits' => $data['edits'] ?? null,
            'tags' => array_values(array_unique($data['tags'] ?? [])),
            'rotation' => $rotation,
            'status' => 'done',
            'skip_reason' => null,
            'admin_id' => $request->user('admin')->id,
            'seconds' => $labelPage->seconds + (int) ($data['seconds'] ?? 0),
            'labeled_at' => now(),
        ]);

        return response()->json(['next_id' => $this->afterId($labelPage), 'stats' => $this->stats()]);
    }

    public function skip(Request $request, LabelPage $labelPage): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', Rule::in(LabelPage::SKIP_REASONS)],
            'seconds' => ['nullable', 'integer', 'min:0', 'max:7200'],
        ]);

        $labelPage->update([
            'status' => 'skipped',
            'skip_reason' => $data['reason'],
            'admin_id' => $request->user('admin')->id,
            'seconds' => $labelPage->seconds + (int) ($data['seconds'] ?? 0),
            'labeled_at' => now(),
        ]);

        return response()->json(['next_id' => $this->afterId($labelPage), 'stats' => $this->stats()]);
    }

    /**
     * Takes a skip back: the page is labeled again if it has cells, else to
     * label. `labeled_at` is when it was checked before the skip, null if it
     * never was: a mistaken skip must not make a page count as checked.
     */
    public function unskip(Request $request, LabelPage $labelPage): JsonResponse
    {
        $data = $request->validate(['labeled_at' => ['nullable', 'date']]);
        abort_unless($labelPage->status === 'skipped', 409, 'This page is not skipped.');

        $checked = $labelPage->cells !== null && isset($data['labeled_at']) ? Carbon::parse($data['labeled_at'])->setTimezone(config('app.timezone')) : null;
        // The 2025 app scans came with cells no one had checked: they are labeled only once someone saves them.
        $labeled = $checked !== null || ($labelPage->cells !== null && $labelPage->source !== 'app_2025');
        $labelPage->update([
            'status' => $labeled ? 'done' : 'todo',
            'skip_reason' => null,
            'labeled_at' => $checked,
            'admin_id' => $checked ? $labelPage->admin_id : null,
        ]);

        return response()->json(['data' => ['status' => $labelPage->status, 'labeled_at' => $labelPage->labeled_at]]);
    }

    /** The cells on the page now, read as text the way the app would. */
    public function read(Request $request, LabelPage $labelPage): JsonResponse
    {
        $data = $request->validate([
            'lang' => ['required', Rule::in(TranslationController::READABLE_LANGS)],
            'cells' => ['present', 'array', 'max:3000'],
            'cells.*' => ['array', 'size:5'],
            'cells.*.*' => ['numeric'],
            'rotation' => ['nullable', 'integer', Rule::in(LabelPage::ROTATIONS)],
        ]);
        if (! BrailleReader::installed()) {
            return response()->json(['message' => 'The braille reader is not installed on this server.'], 503);
        }
        [$width, $height] = $labelPage->photoSize();
        [$width, $height] = LabelPage::frame($width, $height, (int) ($data['rotation'] ?? 0));

        try {
            return response()->json(['data' => BrailleReader::read($data['cells'], $width, $height, $data['lang'])]);
        } catch (\RuntimeException $e) {
            report($e);

            return response()->json(['message' => 'The braille reader could not read these cells.'], 500);
        }
    }

    public function classifier(): BinaryFileResponse
    {
        return $this->modelFile(self::CLASSIFIER);
    }

    public function detector(): BinaryFileResponse
    {
        return $this->modelFile(self::DETECTOR);
    }

    /** The model's URL with its file time, so a replaced model is not served from the browser cache. */
    private function modelUrl(string $file, string $route): ?string
    {
        $path = storage_path($file);

        return is_file($path) ? route($route, ['v' => filemtime($path)]) : null;
    }

    private function modelFile(string $file): BinaryFileResponse
    {
        abort_unless(is_file(storage_path($file)), 404);

        return response()->file(storage_path($file), [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /**
     * Where to go once a page is saved or skipped: the queue's next page, or
     * for an old page, the next page of the same set (they are looked over,
     * not queued).
     */
    private function afterId(LabelPage $page): ?int
    {
        if ($page->isOld()) {
            return LabelPage::query()->where('source', $page->source)->where('origin', $page->origin)
                ->where('id', '>', $page->id)->orderBy('id')->value('id');
        }

        return $this->nextId($page->id);
    }

    /** The page labeled before this one; for an old page, the one before it in its set. */
    private function prevId(LabelPage $page): ?int
    {
        if ($page->isOld()) {
            return LabelPage::query()->where('source', $page->source)->where('origin', $page->origin)
                ->where('id', '<', $page->id)->orderByDesc('id')->value('id');
        }

        return LabelPage::query()->where('source', 'phone')->where('status', '!=', 'todo')->where('labeled_at', '<', $page->labeled_at ?? now())
            ->orderByDesc('labeled_at')->value('id');
    }

    /** The most useful page nobody has labeled yet. */
    private function nextId(?int $after = null): ?int
    {
        return LabelPage::query()
            ->where('source', 'phone')
            ->where('status', 'todo')
            ->when($after, fn ($q) => $q->where('id', '!=', $after))
            ->orderByDesc('priority')
            ->orderBy('id')
            ->value('id');
    }

    /**
     * Progress of the labeling queue (phone scans; the old sets came
     * labeled, so their cells are not counted as work), and the time spent:
     * labeling plus reviewing the old sets' pages. Today counts phone pages
     * labeled and old pages checked (saved or skipped) today.
     *
     * @return array<string, mixed>
     */
    private function stats(): array
    {
        $rows = LabelPage::query()
            ->where('source', 'phone')
            ->selectRaw('split, status, COUNT(*) as pages, SUM(seconds) as seconds')
            ->groupBy('split', 'status')
            ->get();

        $count = fn (string $split, string $status) => (int) ($rows->first(fn ($r) => $r->split === $split && $r->status === $status)?->pages ?? 0);
        $cells = 0;
        LabelPage::query()->where('source', 'phone')->where('status', 'done')->select(['id', 'cells'])->chunkById(200, function ($pages) use (&$cells) {
            foreach ($pages as $page) {
                $cells += count($page->cellList());
            }
        });

        return [
            'train' => ['todo' => $count('train', 'todo'), 'done' => $count('train', 'done'), 'skipped' => $count('train', 'skipped')],
            'test' => ['todo' => $count('test', 'todo'), 'done' => $count('test', 'done'), 'skipped' => $count('test', 'skipped')],
            'cells' => $cells,
            'seconds' => (int) LabelPage::query()->sum('seconds'),
            'today' => LabelPage::query()->where('labeled_at', '>=', now()->startOfDay())
                ->where(fn ($q) => $q->where('status', 'done')->orWhere('source', '!=', 'phone'))->count(),
        ];
    }
}
