<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Story;
use App\Support\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Stories and updates" on the website's home page. The home page shows the
 * newest published ones (welcome.blade.php), so what is saved here is live.
 */
class StoryController extends Controller
{
    /** Uploaded images live on the public disk under this folder (served at /storage/stories/...). */
    private const DIR = 'stories';

    /** How many stories the home page shows (the newest published ones). */
    public const SHOWN = 4;

    public function index(): Response
    {
        return Inertia::render('stories', [
            'stories' => Story::query()->orderByDesc('published_on')->orderByDesc('id')->get()
                ->map(fn (Story $story) => [
                    'id' => $story->id,
                    'title' => $story->title,
                    'url' => $story->url,
                    'image' => $story->image,
                    'source' => $story->source,
                    'published_on' => $story->published_on->toDateString(),
                    'is_published' => $story->is_published,
                ]),
            'locales' => collect(Site::locales())->map(fn ($cfg, $code) => ['code' => $code, 'name' => $cfg['name']])->values(),
            'homeUrl' => Site::url('home', 'en').'#news',
            'shown' => self::SHOWN,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $story = new Story;
        $this->fill($story, $request);
        $story->save();

        return back();
    }

    public function update(Request $request, Story $story): RedirectResponse
    {
        $this->fill($story, $request);
        $story->save();

        return back();
    }

    /** Show or hide a story without opening the editor. */
    public function publish(Request $request, Story $story): RedirectResponse
    {
        $story->update(['is_published' => $request->boolean('is_published')]);

        return back();
    }

    public function destroy(Story $story): RedirectResponse
    {
        $this->forgetImage($story->image);
        $story->delete();

        return back();
    }

    private function fill(Story $story, Request $request): void
    {
        $codes = array_keys(Site::locales());
        $rules = [
            'title' => ['required', 'array'],
            'title.en' => ['required', 'string', 'max:200'],
            'url' => ['nullable', 'url:http,https', 'max:1024'],
            'source' => ['nullable', 'string', 'max:80'],
            'published_on' => ['required', 'date'],
            'is_published' => ['boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['boolean'],
        ];
        foreach ($codes as $code) {
            $rules['title.'.$code] ??= ['nullable', 'string', 'max:200'];
        }
        $data = $request->validate($rules, [
            'title.en.required' => 'The English title is required; other languages fall back to it.',
            'image.max' => 'The image must be 4 MB or smaller.',
        ]);

        $story->fill([
            'title' => collect($codes)->mapWithKeys(fn ($code) => [$code => trim((string) ($data['title'][$code] ?? '')) ?: null])->all(),
            'url' => $data['url'] ?? null,
            'source' => $data['source'] ?? null,
            'published_on' => $data['published_on'],
            'is_published' => $request->boolean('is_published', true),
        ]);

        if ($request->hasFile('image')) {
            $this->forgetImage($story->image);
            $story->image = '/storage/'.$request->file('image')->store(self::DIR, 'public');
        } elseif ($request->boolean('remove_image')) {
            $this->forgetImage($story->image);
            $story->image = null;
        }
    }

    /** Delete an image this page uploaded (the original stories' images ship with the site and stay). */
    private function forgetImage(?string $image): void
    {
        if ($image && str_starts_with($image, '/storage/'.self::DIR.'/')) {
            Storage::disk('public')->delete(substr($image, strlen('/storage/')));
        }
    }
}
