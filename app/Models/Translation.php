<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Translation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'result_braille', 'result', 'result_json',
        'input_file', 'result_marked', 'lang', 'is_fav', 'rating', 'legacy_id',
        'onboarding',
    ];

    protected $hidden = ['legacy_id'];

    protected function casts(): array
    {
        return [
            'is_fav' => 'boolean',
            'onboarding' => 'boolean',
            'rating' => 'integer',
            'hidden_at' => 'datetime',
        ];
    }

    /**
     * Photos of scans recognised on the phone live here on the public disk.
     * Flat, not per user: an anonymous account's history moves to the
     * account it is linked to, and the files must not have to move with it.
     */
    public const SCAN_DIR = 'scans';

    /**
     * Who read a scan (result_json's engine) with its photo and cells kept
     * here, so its marks can be redrawn, read again and labeled: the phone, or
     * this website's photo translator, whose readings have no user.
     */
    public const KEPT_ENGINES = ['device', 'web'];

    /** Small copies of those photos for the admin lists, under the same names, made by thumbFile(). */
    public const THUMB_DIR = 'scan-thumbs';

    /** Their long side in pixels: the lists show 40 px squares, twice that on sharp screens. */
    private const THUMB_SIDE = 160;

    protected static function booted(): void
    {
        static::deleted(fn (Translation $t) => $t->deleteStoredPhoto());
    }

    /**
     * The photo's path on the public disk when this server holds it, else
     * null. Scans recognised by the OCR host keep their files over there and
     * store a path on that host ("results/...") instead.
     */
    public function storedPhotoPath(): ?string
    {
        $path = (string) $this->input_file;

        return str_starts_with($path, self::SCAN_DIR.'/') ? $path : null;
    }

    /** Keeps one reading of the website's photo translator: the photo as it was read, and the scan as the app stores one. */
    public static function keepWebReading(string $jpeg, array $scan, string $lang, string $text, string $braille): self
    {
        $path = self::SCAN_DIR.'/'.Str::uuid().'.jpg';
        $disk = Storage::disk('public');
        if (! $disk->put($path, $jpeg)) {
            throw new \RuntimeException('The photo could not be saved.');
        }
        try {
            return self::create([
                'lang' => $lang, 'result' => $text, 'result_braille' => $braille,
                'result_json' => json_encode(['engine' => 'web'] + $scan),
                'input_file' => $path, 'result_marked' => $disk->url($path),
            ]);
        } catch (\Throwable $e) {
            $disk->delete($path);
            throw $e;
        }
    }

    public function deleteStoredPhoto(): void
    {
        if ($path = $this->storedPhotoPath()) {
            self::deletePhoto($path);
        }
    }

    /** Deletes a photo kept here and its small copy. */
    public static function deletePhoto(string $path): void
    {
        Storage::disk('public')->delete([$path, self::thumbPath($path)]);
    }

    private static function thumbPath(string $photo): string
    {
        return self::THUMB_DIR.'/'.basename($photo);
    }

    public function hasThumb(): bool
    {
        $path = $this->storedPhotoPath();

        return $path !== null && Storage::disk('public')->exists(self::thumbPath($path));
    }

    /**
     * The small picture for a list. A plain file once made, which the web
     * server sends without starting PHP; until then the address that makes
     * it. Pictures kept on the OCR host have no small copy.
     */
    public function thumbUrl(): ?string
    {
        $path = $this->storedPhotoPath();
        if ($path === null) {
            return $this->markedImageUrl();
        }

        return $this->hasThumb()
            ? Storage::disk('public')->url(self::thumbPath($path))
            : route('admin.translations.thumb', $this);
    }

    /** The small picture's file, made if it is not there yet; null when the photo is gone or unreadable. */
    public function thumbFile(): ?string
    {
        $path = $this->storedPhotoPath();
        if ($path === null) {
            return null;
        }
        $disk = Storage::disk('public');
        $thumb = $disk->path(self::thumbPath($path));
        if (is_file($thumb)) {
            return $thumb;
        }
        if (! $disk->exists($path)) {
            return null;
        }
        ini_set('memory_limit', '512M');
        if (! $image = @imagecreatefromstring((string) $disk->get($path))) {
            return null;
        }

        [$width, $height] = [imagesx($image), imagesy($image)];
        $scale = min(1, self::THUMB_SIDE / max($width, $height));
        [$w, $h] = [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];
        $small = imagecreatetruecolor($w, $h);
        imagecopyresampled($small, $image, 0, 0, 0, 0, $w, $h, $width, $height);

        File::ensureDirectoryExists(dirname($thumb));
        // Written aside, then moved: two requests for the same scan never read half a file.
        $part = "{$thumb}.".uniqid().'.part';
        imagejpeg($small, $part, 78);
        rename($part, $thumb);

        return $thumb;
    }

    /**
     * The marked-up picture as an absolute URL. Scans read on the phone store
     * one already; those the OCR host read store a path on that host.
     */
    public function markedImageUrl(): ?string
    {
        return $this->ocrHostUrl($this->result_marked);
    }

    /** An absolute URL as is; a path on the OCR host made absolute; null for nothing usable. */
    public function ocrHostUrl(?string $path): ?string
    {
        $path = (string) $path;

        if ($path === '' || str_ends_with($path, '/.jpg')) {
            return null;
        }

        return preg_match('#^https?://#', $path) ? $path : rtrim(config('braille.ocr_host_url'), '/').'/'.ltrim($path, '/');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The scan's page in the labeling queue, if it is there. */
    public function labelPage(): HasOne
    {
        return $this->hasOne(LabelPage::class);
    }

    /**
     * True when the OCR found nothing. Historically about one scan in ten —
     * worth being able to filter on rather than inferring from an empty string.
     */
    public function getFailedAttribute(): bool
    {
        return trim((string) $this->result) === '';
    }
}
