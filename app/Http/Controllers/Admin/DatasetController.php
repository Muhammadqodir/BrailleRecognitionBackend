<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LabelPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Everything the models train and are tested on, as a table or a photo grid: the labeling
 * queue's phone scans and the pages of the old sets, each with its split and
 * status, what was changed on it, and its tags, which can be fixed here
 * without opening the page. Skipped pages are not part of the dataset: they
 * show only when asked for, by the Skipped status or by number. Their rows
 * stay, or the nightly labels:queue would queue the same scans again.
 */
class DatasetController extends Controller
{
    private const SORTABLE = ['labeled_at', 'priority', 'id', 'seconds'];

    public function index(Request $request): Response
    {
        [$query, $filters] = self::filtered($request);
        $perPage = in_array((int) $request->input('per_page'), [10, 20, 30, 50, 100], true) ? (int) $request->input('per_page') : 50;

        // Photo grid or table; the last one picked is kept for the session.
        $view = in_array($request->input('view'), ['grid', 'table'], true) ? $request->input('view') : $request->session()->get('dataset.view', 'table');
        $request->session()->put('dataset.view', $view);

        // Pages tagged or skipped under a filter drop out of it, and everything after them moves up:
        // `shift` is how many did on the way here, so that Next does not jump over that many unseen pages.
        $shift = max(0, $request->integer('shift'));
        $page = max(1, $request->integer('page'));
        $total = $query->toBase()->getCountForPagination();

        $rows = $query
            ->with(['translation:id,result_marked', 'admin:id,name'])
            ->select(['id', 'translation_id', 'source', 'origin', 'stem', 'image_path', 'split', 'status', 'skip_reason', 'priority', 'issues', 'cells', 'edits', 'tags', 'rotation', 'crop', 'admin_id', 'seconds', 'labeled_at'])
            ->offset(max(0, ($page - 1) * $perPage - $shift))
            ->limit($perPage)
            ->get();
        $pages = (new LengthAwarePaginator($rows, $total + $shift, $perPage, $page, ['path' => $request->url()]))->withQueryString();

        $pages->through(fn (LabelPage $page) => [
            'id' => $page->id,
            'translation_id' => $page->translation_id,
            'source' => $page->source,
            'origin' => $page->origin,
            'stem' => $page->stem,
            'image_url' => $page->photoUrl(),
            'thumb_url' => $page->thumbUrl(),
            'split' => $page->split,
            'status' => $page->status,
            'skip_reason' => $page->skip_reason,
            'tags' => $page->tagList(),
            'cells' => $page->cells === null ? null : count($page->cellList()),
            'model_cells' => $page->issues['cells'] ?? null,
            'issues' => $page->issues,
            'edits' => $page->edits,
            'priority' => $page->priority,
            'labeled_by' => $page->admin?->name,
            'labeled_at' => $page->labeled_at,
            'seconds' => $page->seconds,
        ]);

        $kept = fn () => LabelPage::query()->where('status', '!=', 'skipped');
        $count = fn (Builder $q, string $column) => $q->selectRaw("{$column} as v, COUNT(*) as c")->groupBy($column)->pluck('c', 'v')->map(fn ($c) => (int) $c);

        return Inertia::render('dataset', [
            'pages' => [...$pages->toArray(), 'total' => $total],
            'splitCounts' => $count($kept(), 'split'),
            'sourceCounts' => $count($kept(), 'source'),
            'checkedCounts' => [
                'yes' => $kept()->whereNotNull('labeled_at')->count(),
                'no' => $kept()->whereNull('labeled_at')->count(),
            ],
            'readyCount' => LabelPage::query()->ready()->count(),
            'training' => $this->training(),
            'statusCounts' => $count(LabelPage::query(), 'status'),
            'tagCounts' => collect(LabelPage::TAGS)->mapWithKeys(fn ($tag) => [$tag => $kept()->whereJsonContains('tags', $tag)->count()]),
            'tagNames' => LabelPage::TAGS,
            'filters' => [...$filters, 'per_page' => $perPage, 'view' => $view],
        ]);
    }

    /**
     * The pages the table's filters pick, in the table's order, and the
     * filters as read. The labeling page's review walks the same list.
     *
     * @return array{0: Builder<LabelPage>, 1: array{search: int|null, ready: true|null, split: list<string>, source: list<string>, origin: list<string>, status: list<string>, checked: list<string>, tag: list<string>, sort: string, direction: string}}
     */
    public static function filtered(Request $request): array
    {
        $sort = in_array($request->string('sort')->value(), self::SORTABLE, true) ? $request->string('sort')->value() : 'labeled_at';
        $direction = $request->string('direction')->value() === 'asc' ? 'asc' : 'desc';
        $splits = array_values(array_intersect((array) $request->input('split', []), LabelPage::SPLITS));
        $sources = array_values(array_intersect((array) $request->input('source', []), LabelPage::SOURCES));
        $origins = array_values(array_filter((array) $request->input('origin', []), 'is_string'));
        $statuses = array_values(array_intersect((array) $request->input('status', []), LabelPage::STATUSES));
        $tags = array_values(array_intersect((array) $request->input('tag', []), [...LabelPage::TAGS, 'none']));
        // yes: someone saved or skipped it on the labeling page; no: not looked at yet.
        $checked = array_values(array_intersect((array) $request->input('checked', []), ['yes', 'no']));
        $search = $request->integer('search') ?: null;
        $ready = $request->boolean('ready');

        $query = LabelPage::query()
            ->when($search, fn (Builder $q) => $q->where(fn (Builder $w) => $w->where('id', $search)->orWhere('translation_id', $search)))
            ->when($ready, fn (Builder $q) => $q->ready())
            ->when($splits !== [], fn (Builder $q) => $q->whereIn('split', $splits))
            ->when($sources !== [], fn (Builder $q) => $q->whereIn('source', $sources))
            ->when($origins !== [], fn (Builder $q) => $q->whereIn('origin', $origins))
            ->when($statuses !== [], fn (Builder $q) => $q->whereIn('status', $statuses))
            ->when($statuses === [] && ! $search, fn (Builder $q) => $q->where('status', '!=', 'skipped'))
            ->when($checked === ['yes'], fn (Builder $q) => $q->whereNotNull('labeled_at'))
            ->when($checked === ['no'], fn (Builder $q) => $q->whereNull('labeled_at'))
            ->when($tags !== [], fn (Builder $q) => $q->where(function (Builder $w) use ($tags) {
                foreach ($tags as $tag) {
                    if ($tag === 'none') {
                        $w->orWhere(fn (Builder $n) => $n->whereNull('tags')->orWhereJsonLength('tags', 0));
                    } else {
                        $w->orWhereJsonContains('tags', $tag);
                    }
                }
            }))
            ->orderBy($sort, $direction)
            ->orderByDesc('id');

        return [$query, [
            'search' => $search,
            'ready' => $ready ?: null,
            'split' => $splits,
            'source' => $sources,
            'origin' => $origins,
            'status' => $statuses,
            'checked' => $checked,
            'tag' => $tags,
            'sort' => $sort,
            'direction' => $direction,
        ]];
    }

    /**
     * What a training run uses, set by set: labeled pages and cells per
     * source, origin and split. Hand-labeled pages: train (a few people's
     * held out at export to pick the best epoch) and test (human_test).
     * Old sets: old_train is trained on, old_val is not used since H1, the
     * benchmarks are test sets. Counted once a minute at most.
     *
     * @return list<array{source: string, origin: string|null, split: string, pages: int, cells: int}>
     */
    private function training(): array
    {
        $stamp = LabelPage::query()->where('status', 'done')->selectRaw('COUNT(*) as n, MAX(updated_at) as t')->first();

        return Cache::remember('dataset.training.'.md5($stamp->n.'|'.$stamp->t), 600, function () {
            $groups = [];
            LabelPage::query()->where('status', 'done')->select(['id', 'source', 'origin', 'split', 'cells'])
                ->chunkById(300, function ($pages) use (&$groups) {
                    foreach ($pages as $page) {
                        $key = "{$page->source}|{$page->origin}|{$page->split}";
                        $groups[$key] ??= ['source' => $page->source, 'origin' => $page->origin, 'split' => $page->split, 'pages' => 0, 'cells' => 0];
                        $groups[$key]['pages']++;
                        // Count the cells without decoding them: one '[' opens the list, one each cell.
                        $groups[$key]['cells'] += max(0, substr_count((string) $page->cells, '[') - 1);
                    }
                });

            return array_values($groups);
        });
    }

    /** Sets or clears one tag on one or more pages. */
    public function tag(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer'],
            'tag' => ['required', Rule::in(LabelPage::TAGS)],
            'on' => ['required', 'boolean'],
        ]);

        $pages = LabelPage::query()->whereIn('id', $data['ids'])->get(['id', 'tags']);
        foreach ($pages as $page) {
            $tags = array_values(array_diff($page->tags ?? [], [$data['tag']]));
            if ($data['on']) {
                $tags[] = $data['tag'];
            }
            // Keep the declared order, so the same tags always read the same.
            $page->update(['tags' => array_values(array_intersect(LabelPage::TAGS, $tags))]);
        }

        return response()->json(['data' => $pages->mapWithKeys(fn (LabelPage $p) => [$p->id => $p->tags])]);
    }
}
