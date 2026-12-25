<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreRankKeyword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Adds and removes the searches on the dashboard's "Search positions" card. */
class StoreRankKeywordController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['keyword' => mb_strtolower(Str::squish((string) $request->input('keyword')))]);
        $data = $request->validate([
            'country' => ['required', Rule::in(StoreRankKeyword::COUNTRIES)],
            'keyword' => [
                'required', 'string', 'max:64',
                Rule::unique('store_rank_keywords')->where('country', $request->input('country')),
            ],
        ], ['keyword.unique' => 'This keyword is already on the list.']);

        if (StoreRankKeyword::count() >= StoreRankKeyword::MAX) {
            throw ValidationException::withMessages([
                'keyword' => 'The list is full ('.StoreRankKeyword::MAX.' keywords). Remove one first.',
            ]);
        }

        StoreRankKeyword::create($data);

        return back();
    }

    /** Counts the keyword in the average chart, or only tracks it. */
    public function update(Request $request, StoreRankKeyword $keyword): RedirectResponse
    {
        $keyword->update($request->validate(['in_average' => ['required', 'boolean']]));

        return back();
    }

    /** Past positions stay in store_ranks, so adding it again brings them back. */
    public function destroy(StoreRankKeyword $keyword): RedirectResponse
    {
        $keyword->delete();

        return back();
    }
}
