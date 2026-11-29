<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ManuscriptFile extends Model
{
    use HasFactory;

    public const TYPE_PDF = 'pdf';
    public const TYPE_IMAGE = 'image';
    public const TYPE_DOCUMENT = 'document';

    public const PDF_EXTENSIONS = ['pdf'];
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'];
    public const DOCUMENT_EXTENSIONS = ['doc', 'docx'];

    public const ACCEPTED_EXTENSIONS = [
        'pdf',
        'jpg',
        'jpeg',
        'png',
        'webp',
        'gif',
        'bmp',
        'doc',
        'docx',
    ];

    protected $fillable = [
        'manuscript_id',
        'file_type',
        'title',
        'file_path',
        'thumbnail_path',
        'original_name',
        'mime_type',
        'extension',
        'file_size',
        'width',
        'height',
        'sort_order',
        'published',
    ];

    protected $casts = [
        'manuscript_id' => 'integer',
        'file_size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'sort_order' => 'integer',
        'published' => 'boolean',
    ];

    public function manuscript(): BelongsTo
    {
        return $this->belongsTo(Manuscript::class, 'manuscript_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true);
    }

    public static function resolveFileType(string $extension): ?string
    {
        $ext = strtolower(ltrim(trim($extension), '.'));

        if (in_array($ext, self::PDF_EXTENSIONS, true)) {
            return self::TYPE_PDF;
        }

        if (in_array($ext, self::IMAGE_EXTENSIONS, true)) {
            return self::TYPE_IMAGE;
        }

        if (in_array($ext, self::DOCUMENT_EXTENSIONS, true)) {
            return self::TYPE_DOCUMENT;
        }

        return null;
    }

    public static function typeLabels(): array
    {
        return [
            self::TYPE_PDF => 'فایل PDF',
            self::TYPE_IMAGE => 'تصویر نسخه',
            self::TYPE_DOCUMENT => 'سند متنی (Word)',
        ];
    }

    public function isEffectivelyPublished(): bool
    {
        if (! $this->published) {
            return false;
        }

        $manuscript = $this->relationLoaded('manuscript')
            ? $this->manuscript
            : $this->manuscript()->first();

        return (bool) ($manuscript?->published);
    }

    public function storageDisk(): string
    {
        return $this->isEffectivelyPublished() ? 'manuscripts' : 'manuscripts_private';
    }

    protected function displayTitle(): Attribute
    {
        return Attribute::make(
            get: fn (): string => filled($this->title)
                ? trim((string) $this->title)
                : (string) ($this->original_name ?: ('فایل #' . $this->id))
        );
    }

    protected function humanFileSize(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $bytes = (int) $this->file_size;
                if ($bytes <= 0) {
                    return '—';
                }
                if ($bytes >= 1073741824) {
                    return number_format($bytes / 1073741824, 2) . ' GB';
                }
                if ($bytes >= 1048576) {
                    return number_format($bytes / 1048576, 2) . ' MB';
                }
                if ($bytes >= 1024) {
                    return number_format($bytes / 1024, 1) . ' KB';
                }

                return $bytes . ' B';
            }
        );
    }

    protected function serveUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): string => route('manuscripts.file.serve', [
                'manuscript' => $this->manuscript_id,
                'file' => $this->id,
            ])
        );
    }

    protected function downloadUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): string => route('manuscripts.file.download', [
                'manuscript' => $this->manuscript_id,
                'file' => $this->id,
            ])
        );
    }

    protected function thumbnailUrl(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                if ($this->file_type !== self::TYPE_IMAGE) {
                    return null;
                }

                // Published thumbnails are served directly by LiteSpeed as static assets (zero PHP overhead).
                if ($this->isEffectivelyPublished() && filled($this->thumbnail_path) && Storage::disk('manuscripts')->exists($this->thumbnail_path)) {
                    return Storage::disk('manuscripts')->url($this->thumbnail_path);
                }

                return $this->serve_url;
            }
        );
    }
}
