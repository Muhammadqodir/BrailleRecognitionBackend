<?php

namespace App\Models;

use App\Support\LabelQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * A page of the training data: a phone scan in the labeling queue (see the
 * create_label_pages migration), or a page of one of the older sets the
 * models also train and are tested on (see add_old_sets_to_label_pages).
 */
class LabelPage extends Model
{
    public const STATUSES = ['todo', 'done', 'skipped'];

    /**
     * phone: our app's scans, labeled by hand on the labeling page.
     * app_2025: app scans of 2025 labeled by the OCR server then.
     * angelina: AngelinaDataset (book pages and user photos, human labels).
     * dsbi: DSBI flatbed scans (human labels).
     */
    public const SOURCES = ['phone', 'app_2025', 'angelina', 'dsbi'];

    /** val: the old sets' own validation pages (phone pages pick theirs at export). */
    public const SPLITS = ['train', 'val', 'test'];

    /**
     * What kind of braille the page shows; a page can be more than one.
     * two_sided: the back's dents show between the front's dots (only the
     * front is labeled); box_braille: on a box or other packaging;
     * pc_screen: a photo of a computer screen; screenshot: a picture taken
     * on the device itself, no camera; plate: a sign or a plate.
     */
    public const TAGS = ['two_sided', 'box_braille', 'pc_screen', 'screenshot', 'plate'];

    public const SKIP_REASONS = ['not_braille', 'unreadable', 'rotated', 'duplicate', 'check_later', 'other'];

    /** The long side of the grid's pictures, in pixels: sharp enough to see dents between the dots. */
    private const THUMB_SIDE = 1280;

    /** The same for the table, which shows 36 px squares. */
    private const SMALL_SIDE = 160;

    /** Clockwise turns of the photo the labeler can choose. */
    public const ROTATIONS = [0, 90, 180, 270];

    protected $fillable = [
        'translation_id', 'source', 'origin', 'stem', 'image_path', 'width', 'height', 'split', 'status', 'skip_reason', 'priority', 'issues',
        'suggestions', 'cells', 'edits', 'tags', 'rotation', 'crop', 'admin_id', 'seconds', 'labeled_at',
    ];

    /**
     * The size of the picture the cells are in: the photo's own size, turned.
     *
     * @return array{0: int|float, 1: int|float}
     */
    public static function frame(int|float $width, int|float $height, int $rotation): array
    {
        return $rotation % 180 === 0 ? [$width, $height] : [$height, $width];
    }

    /**
     * Whether a box's centre is inside the kept part of the photo.
     *
     * @param  list<float|int>  $box  [x1, y1, x2, y2, ...]
     * @param  list<float|int>|null  $crop
     */
    public static function inCrop(array $box, ?array $crop): bool
    {
        if (! $crop) {
            return true;
        }
        $cx = ($box[0] + $box[2]) / 2;
        $cy = ($box[1] + $box[3]) / 2;

        return $cx >= $crop[0] && $cx <= $crop[2] && $cy >= $crop[1] && $cy <= $crop[3];
    }

    protected function casts(): array
    {
        return [
            'rotation' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'crop' => 'array',
            'priority' => 'float',
            'issues' => 'array',
            'edits' => 'array',
            'tags' => 'array',
            'seconds' => 'integer',
            'labeled_at' => 'datetime',
        ];
    }

    /**
     * The page's tags that are still in use, in their declared order.
     *
     * @return list<string>
     */
    public function tagList(): array
    {
        return array_values(array_intersect(self::TAGS, $this->tags ?? []));
    }

    /**
     * The pages a training run uses, to train or to test: every labeled one.
     * A 2025 app scan is labeled once somebody has saved it; AngelinaDataset
     * and DSBI came labeled by people, their old validation pages included.
     *
     * @param  Builder<LabelPage>  $query
     */
    public function scopeReady(Builder $query): void
    {
        $query->where('status', 'done')->where(fn (Builder $q) => $q
            ->where('source', '!=', 'app_2025')
            ->orWhereNotNull('labeled_at'));
    }

    public function translation(): BelongsTo
    {
        return $this->belongsTo(Translation::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    /** Whether the page is from one of the old sets: it has a photo of its own, no translation. */
    public function isOld(): bool
    {
        return $this->source !== null && $this->source !== 'phone';
    }

    /**
     * The photo's own size, unturned: what the phone's cells (or an old
     * page's imported cells, before any turn) are in.
     *
     * @return array{0: int, 1: int}
     */
    public function photoSize(): array
    {
        if ($this->isOld()) {
            return [(int) $this->width, (int) $this->height];
        }
        [, $width, $height] = $this->translation ? LabelQueue::modelCells($this->translation) : [null, 0, 0];

        return [$width, $height];
    }

    /** Where the photo is on this server, if it is there. */
    public function photoFile(): ?string
    {
        if ($this->isOld()) {
            $path = $this->image_path ? storage_path('app/'.$this->image_path) : null;
        } else {
            $stored = $this->translation?->storedPhotoPath();
            $path = $stored && Storage::disk('public')->exists($stored) ? Storage::disk('public')->path($stored) : null;
        }

        return $path && is_file($path) ? $path : null;
    }

    public function photoUrl(): ?string
    {
        return $this->isOld()
            ? ($this->image_path ? route('admin.labeling.photo', $this) : null)
            : $this->translation?->markedImageUrl();
    }

    /** The grid's picture of the page; its address changes when the page is turned or cropped. */
    public function thumbUrl(bool $small = false): string
    {
        return route('admin.labeling.thumb', [$this, 'v' => $this->thumbKey(), ...($small ? ['small' => 1] : [])]);
    }

    private function thumbKey(): string
    {
        return substr(md5(json_encode([$this->rotation ?? 0, $this->crop])), 0, 8);
    }

    /** Makes the grid's picture the first time it is asked for: turned and cropped as in labels:export, long side THUMB_SIDE (SMALL_SIDE when small). */
    public function thumbFile(bool $small = false): ?string
    {
        $dir = storage_path('app/label-thumbs');
        $thumb = "{$dir}/{$this->id}-{$this->thumbKey()}".($small ? '-s' : '').'.jpg';
        if (is_file($thumb)) {
            return $thumb;
        }
        if (! $file = $this->photoFile()) {
            return null;
        }
        ini_set('memory_limit', '512M');
        if (! $image = @imagecreatefromstring((string) file_get_contents($file))) {
            return null;
        }

        [$width, $height] = [imagesx($image), imagesy($image)];
        $crop = $this->crop;
        $side = $crop ? max($crop[2] - $crop[0], $crop[3] - $crop[1]) : max($width, $height);
        $scale = min(1, ($small ? self::SMALL_SIDE : self::THUMB_SIDE) / max(1, $side));
        if ($scale < 1) {
            [$w, $h] = [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];
            $scaled = imagecreatetruecolor($w, $h);
            imagecopyresampled($scaled, $image, 0, 0, 0, 0, $w, $h, $width, $height);
            $image = $scaled;
        }
        if ($this->rotation) {
            // GD turns counter-clockwise.
            $image = imagerotate($image, 360 - $this->rotation, 0);
        }
        if ($crop) {
            $x = max(0, (int) round($crop[0] * $scale));
            $y = max(0, (int) round($crop[1] * $scale));
            $image = imagecrop($image, [
                'x' => $x, 'y' => $y,
                'width' => max(1, min(imagesx($image), (int) round($crop[2] * $scale)) - $x),
                'height' => max(1, min(imagesy($image), (int) round($crop[3] * $scale)) - $y),
            ]) ?: $image;
        }

        File::ensureDirectoryExists($dir);
        // Written aside, then moved: two requests for the same page never read half a file.
        $part = "{$thumb}.".uniqid().'.part';
        imagejpeg($image, $part, 82);
        rename($part, $thumb);

        return $thumb;
    }

    /** @return list<list<float>> */
    public function suggestionList(): array
    {
        return self::decodeCells($this->suggestions);
    }

    /** @return list<list<float>> */
    public function cellList(): array
    {
        return self::decodeCells($this->cells);
    }

    /** @return list<list<float>> */
    public static function decodeCells(?string $json): array
    {
        $cells = json_decode((string) $json, true);

        return is_array($cells) ? array_values(array_filter($cells, fn ($c) => is_array($c) && count($c) >= 5)) : [];
    }
}
