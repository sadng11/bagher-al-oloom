<?php

namespace App\Models;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Manuscript extends Model
{
    use HasFactory;

    protected $fillable = [
        'manuscript_category_id',
        'title',
        'author_name',
        'description',
        'external_url',
        'views',
        'downloads',
        'sort_order',
        'published',
    ];

    protected $casts = [
        'manuscript_category_id' => 'integer',
        'views' => 'integer',
        'downloads' => 'integer',
        'sort_order' => 'integer',
        'published' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ManuscriptCategory::class, 'manuscript_category_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(ManuscriptFile::class, 'manuscript_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function publishedFiles(): HasMany
    {
        return $this->files()->where('published', true);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true);
    }

    protected function displayAuthor(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                if (filled($this->author_name)) {
                    return trim((string) $this->author_name);
                }

                if ($this->category && ! $this->category->is_scholar_group) {
                    return (string) $this->category->short_title;
                }

                return '';
            }
        );
    }

    /**
     * Retrieve paginated published manuscripts for a category with optional search and sorting.
     */
    public static function getPublicForCategory(
        ManuscriptCategory $category,
        ?string $search = null,
        string $sortField = 'id',
        string $sortDirection = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        $allowedSortFields = ['id', 'title', 'author_name', 'views', 'downloads', 'sort_order'];
        $safeField = in_array($sortField, $allowedSortFields, true) ? $sortField : 'id';
        $safeDirection = strtolower($sortDirection) === 'asc' ? 'asc' : 'desc';

        $query = self::query()
            ->where('manuscript_category_id', $category->id)
            ->published()
            ->with('category')
            ->withCount('publishedFiles')
            ->with([
                'publishedFiles' => fn (HasMany $relation) => $relation->select([
                    'id',
                    'manuscript_id',
                    'file_type',
                    'file_size',
                    'extension',
                    'sort_order',
                ]),
            ]);

        $term = $search !== null ? trim($search) : '';
        if ($term !== '') {
            $query->where(function (Builder $subQuery) use ($term): void {
                $subQuery->where('title', 'like', "%{$term}%")
                    ->orWhere('author_name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }

        $query->orderBy($safeField, $safeDirection);

        if ($safeField !== 'id') {
            $query->orderByDesc('id');
        }

        return $query->paginate(max(1, $perPage));
    }
}
