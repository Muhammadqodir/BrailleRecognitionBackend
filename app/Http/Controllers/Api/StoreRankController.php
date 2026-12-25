<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StoreRankKeyword;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Daily store search positions from tools/rank-tracker/ranks.py. A re-post of
 * the same day replaces that day's rows.
 */
class StoreRankController extends Controller
{
    /** What to check today: the list edited on the dashboard card. */
    public function keywords(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return response()->json([
            'keywords' => StoreRankKeyword::query()->orderBy('id')->get(['country', 'keyword']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'checked_at' => ['nullable', 'date'],
            'rows' => ['required', 'array', 'max:500'],
            'rows.*.store' => ['required', 'in:app_store,google_play'],
            'rows.*.country' => ['required', 'string', 'size:2'],
            'rows.*.keyword' => ['required', 'string', 'max:64'],
            'rows.*.rank' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'rows.*.source' => ['required', 'string', 'max:16'],
            'rows.*.top' => ['nullable', 'array', 'max:10'],
            'rows.*.top.*.id' => ['required', 'string', 'max:128'],
            'rows.*.top.*.name' => ['nullable', 'string', 'max:128'],
        ]);

        $checkedAt = isset($data['checked_at']) ? Carbon::parse($data['checked_at']) : now();

        // A failed lookup is skipped, so it cannot overwrite a good number
        // from an earlier post of the same day with "not found".
        $rows = collect($data['rows'])
            ->reject(fn ($row) => $row['source'] === 'error')
            ->map(fn ($row) => [
                'date' => $data['date'],
                'store' => $row['store'],
                'country' => strtolower($row['country']),
                'keyword' => mb_strtolower(trim($row['keyword'])),
                'rank' => $row['rank'] ?? null,
                'source' => $row['source'],
                'top' => json_encode(array_map(
                    fn ($app) => ['id' => $app['id'], 'name' => $app['name'] ?? ''],
                    $row['top'] ?? [],
                ), JSON_UNESCAPED_UNICODE),
                'checked_at' => $checkedAt,
            ])
            ->values()
            ->all();

        DB::table('store_ranks')->upsert(
            $rows,
            ['date', 'store', 'country', 'keyword'],
            ['rank', 'source', 'top', 'checked_at'],
        );

        return response()->json(['saved' => count($rows)]);
    }

    private function authorized(Request $request): bool
    {
        $expected = (string) config('services.rank_tracker.token');

        return $expected !== '' && hash_equals('Bearer '.$expected, (string) $request->header('Authorization'));
    }
}
