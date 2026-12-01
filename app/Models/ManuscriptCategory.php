<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ManuscriptCategory extends Model
{
    use HasFactory;

    public const SCHOLARS_SLUG = 'scholars-and-researchers';

    protected $fillable = [
        'slug',
        'title',
        'short_title',
        'is_scholar_group',
        'sort_order',
        'description',
    ];

    protected $casts = [
        'is_scholar_group' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Return the 5 canonical categories: the 4 main scholars plus Scholars & Researchers.
     *
     * @return array<int, array{slug: string, title: string, short_title: string, is_scholar_group: bool, sort_order: int}>
     */
    public static function defaultCategories(): array
    {
        return [
            [
                'slug' => 'sheikh-ahmad-ahsai',
                'title' => 'حاج شیخ احمد احسائی (اعلی الله مقامه)',
                'short_title' => 'حاج شیخ احمد احسائی',
                'is_scholar_group' => false,
                'sort_order' => 1,
            ],
            [
                'slug' => 'seyed-kazem-rashti',
                'title' => 'حاج سید کاظم رشتی (اعلی الله مقامه)',
                'short_title' => 'حاج سید کاظم رشتی',
                'is_scholar_group' => false,
                'sort_order' => 2,
            ],
            [
                'slug' => 'mohammad-karim-khan-kermani',
                'title' => 'حاج محمد کریم خان کرمانی (اعلی الله مقامه)',
                'short_title' => 'حاج محمد کریم خان کرمانی',
                'is_scholar_group' => false,
                'sort_order' => 3,
            ],
            [
                'slug' => 'mirza-mohammad-bagher-hamedani',
                'title' => 'حاج میرزا محمد باقر همدانی (اعلی الله مقامه)',
                'short_title' => 'حاج میرزا محمد باقر همدانی',
                'is_scholar_group' => false,
                'sort_order' => 4,
            ],
            [
                'slug' => self::SCHOLARS_SLUG,
                'title' => 'علما و محققین',
                'short_title' => 'علما و محققین',
                'is_scholar_group' => true,
                'sort_order' => 5,
            ],
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function manuscripts(): HasMany
    {
        return $this->hasMany(Manuscript::class, 'manuscript_category_id')
            ->orderBy('sort_order')
            ->orderByDesc('id');
    }

    public function publishedManuscripts(): HasMany
    {
        return $this->manuscripts()->where('published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function isDefaultCategory(): bool
    {
        $defaultSlugs = array_column(self::defaultCategories(), 'slug');

        return in_array($this->slug, $defaultSlugs, true);
    }
}
