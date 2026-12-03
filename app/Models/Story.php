<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One card of "Stories and updates" on the home page.
 *
 * @property array<string, string|null> $title  one title per site language
 * @property CarbonInterface $published_on
 */
class Story extends Model
{
    protected $fillable = ['title', 'url', 'image', 'source', 'published_on', 'is_published'];

    protected $casts = [
        'title' => 'array',
        'published_on' => 'date',
        'is_published' => 'boolean',
    ];

    /** @param Builder<Story> $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_published', true)->orderByDesc('published_on')->orderByDesc('id');
    }

    /** The title in [locale], or the English one when that language has none. */
    public function titleIn(string $locale): string
    {
        return trim((string) ($this->title[$locale] ?? '')) ?: (string) ($this->title['en'] ?? '');
    }

    /** The date as people write it in [locale]: "4 October 2024", "4 de octubre de 2024", "4 октября 2024 г." */
    public function dateIn(string $locale): string
    {
        $date = $this->published_on->copy()->locale($locale);

        return $locale === 'en' ? $date->isoFormat('D MMMM YYYY') : $date->isoFormat('LL');
    }
}
