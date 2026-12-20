<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LabelPage;
use App\Models\Translation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Scan history.
 *
 * Full history is a Premium feature. Free users see the most recent few and a
 * count of what is held back, which is what the locked-history card in the app
 * renders — so the gate has to report *how much* is hidden, not just hide it.
 */
class TranslationController extends Controller
{
    /** How many past scans a non-subscriber can see. */
    private const FREE_HISTORY_LIMIT = 3;

    /**
     * Scans read by the old OCR host store a path on that host ("results/...").
     * History sends them as absolute URLs so 4.x apps, which take an absolute
     * URL as is, load them from wherever OCR_HOST_URL points (the copy on this
     * server since 2026-11-10) instead of the app's built-in OCR host address.
     * Only the response changes; the stored path stays.
     */
    private function withAbsolutePhotoUrls(iterable $translations): void
    {
        foreach ($translations as $t) {
            $url = $t->markedImageUrl();
            if ($url !== null) {
                $t->result_marked = $url;
            }
        }
    }

    /**
     * GET /api/translations
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isPremium = $user->isPremium();

        $query = $user->translations()->whereNull('hidden_at')->latest('created_at');
        $total = (clone $query)->count();

        if ($isPremium) {
            $perPage = min(50, max(10, (int) $request->query('per_page', 20)));
            $items = $query->paginate($perPage);
            $this->withAbsolutePhotoUrls($items->getCollection());

            return response()->json([
                'data' => $items->items(),
                'locked' => 0,
                'total' => $total,
                'is_premium' => true,
                'next_page' => $items->hasMorePages() ? $items->currentPage() + 1 : null,
            ]);
        }

        $items = $query->limit(self::FREE_HISTORY_LIMIT)->get();
        $this->withAbsolutePhotoUrls($items);

        return response()->json([
            'data' => $items,
            'locked' => max(0, $total - $items->count()),
            'total' => $total,
            'is_premium' => false,
            'next_page' => null,
        ]);
    }

    /**
     * POST /api/translations
     *
     * Two callers. The OCR host records a scan it recognised; it owns the
     * result files and sends their paths. The app records a scan it
     * recognised on the phone and sends the photo itself as `image`, which is
     * kept here and replaces both paths with its own URL. `result_json` then
     * holds the cells the app drew over the photo.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'result_braille' => ['nullable', 'string'],
            'result' => ['nullable', 'string'],
            'result_json' => ['nullable', 'string'],
            'input_file' => ['nullable', 'string', 'max:255'],
            'result_marked' => ['nullable', 'string', 'max:255'],
            'lang' => ['required', 'string', 'max:8'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg', 'max:8192'],
            'onboarding' => ['sometimes', 'boolean'],
        ]);
        unset($validated['image']);

        // The scan from onboarding's "Try it on your own page" is free, once
        // per phone: a reinstall, or a client that sends the flag every time,
        // gets it only while no earlier onboarding scan has read anything.
        $validated['onboarding'] = $request->boolean('onboarding')
            && !$request->user()->readScans()->where('onboarding', true)->exists();

        if ($request->hasFile('image')) {
            $path = $request->file('image')->storeAs(
                Translation::SCAN_DIR, Str::uuid().'.jpg', 'public');
            $validated['input_file'] = $path;
            $validated['result_marked'] = Storage::disk('public')->url($path);
        }

        $translation = $request->user()->translations()->create($validated);

        return response()->json([
            'message' => 'Saved.',
            'data' => $translation,
            // The app shows a different result screen when nothing was found,
            // rather than an empty success.
            'failed' => $translation->failed,
        ], 201);
    }

    /**
     * PATCH /api/translations/{translation}
     *
     * Favourite, rate, or re-read in another braille language: the app reads
     * the stored cells again on the phone and sends the new language and
     * text. Scoped to the owner so one user cannot touch
     * another's row by guessing an id — the legacy backend had exactly that
     * hole on set_fav and set_rating.
     *
     * Or turned by hand: the app reads the photo again turned and sends the
     * turned photo as `image` (a multipart POST with _method=PATCH) with the
     * new cells, which only line up with it. A page already in the labeling
     * queue keeps its photo, since its labels are drawn on that one; the
     * whole change is refused so the row stays consistent.
     */
    public function update(Request $request, Translation $translation): JsonResponse
    {
        if ($translation->user_id !== $request->user()->id || $translation->hidden_at !== null) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'is_fav' => ['nullable', 'boolean'],
            // 👍 = 1, 👎 = -1.
            'rating' => ['nullable', 'integer', 'in:-1,1'],
            'lang' => ['nullable', 'string', 'max:8'],
            'result' => ['nullable', 'string'],
            'result_braille' => ['nullable', 'string'],
            'result_json' => ['nullable', 'string'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg', 'max:8192'],
        ]);
        unset($validated['image']);

        if ($request->hasFile('image')) {
            if (! $translation->storedPhotoPath() || LabelPage::where('translation_id', $translation->id)->exists()) {
                return response()->json(['message' => 'This scan\'s photo cannot be replaced.'], 409);
            }
            $old = $translation->storedPhotoPath();
            $path = $request->file('image')->storeAs(
                Translation::SCAN_DIR, Str::uuid().'.jpg', 'public');
            $validated['input_file'] = $path;
            // A new name, so no cache anywhere shows the old photo under it.
            $validated['result_marked'] = Storage::disk('public')->url($path);
        }

        $translation->fill(array_filter($validated, fn ($v) => $v !== null));
        $translation->save();
        if (isset($old)) {
            Storage::disk('public')->delete($old);
        }

        return response()->json(['message' => 'Updated.', 'data' => $translation]);
    }

    /**
     * DELETE /api/translations/{translation}
     *
     * Removes the scan from the person's history. The row is only marked
     * hidden: free scans are counted from history, so a real delete would
     * give the scan back, and labeling and the admin pages still use it.
     * Asking again for a scan already removed succeeds, so a retry after a
     * lost answer is not reported as a failure.
     */
    public function destroy(Request $request, Translation $translation): JsonResponse
    {
        if ($translation->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        if ($translation->hidden_at === null) {
            $translation->forceFill(['hidden_at' => now()])->save();
        }

        return response()->json(['message' => 'Deleted.']);
    }
}
