<?php

namespace App\Nova;

use App\Models\Manuscript as ManuscriptModel;
use App\Models\ManuscriptCategory as ManuscriptCategoryModel;
use App\Nova\Fields\ManuscriptFiles;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\FormData;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Trix;
use Laravel\Nova\Fields\URL;
use Laravel\Nova\Http\Requests\NovaRequest;

class Manuscript extends Resource
{
    public static $model = ManuscriptModel::class;

    public static $title = 'title';

    public static $search = [
        'id', 'title', 'author_name', 'description',
    ];

    public static function label(): string
    {
        return __('Manuscripts');
    }

    public static function singularLabel(): string
    {
        return __('Manuscript');
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        return parent::indexQuery($request, $query)->with(['category', 'files']);
    }

    public function fields(NovaRequest $request): array
    {
        $categoryOptions = ManuscriptCategoryModel::query()
            ->ordered()
            ->pluck('title', 'id')
            ->all();

        return [
            ID::make(__('ID'), 'id')->sortable(),
            BelongsTo::make(__('Manuscript Category'), 'category', ManuscriptCategory::class)
                ->exceptOnForms()
                ->sortable(),
            Select::make(__('Manuscript Category'), 'manuscript_category_id')
                ->onlyOnForms()
                ->options($categoryOptions)
                ->displayUsingLabels()
                ->rules('required', 'exists:manuscript_categories,id')
                ->help(__('help manuscript category')),
            Text::make(__('Title'), 'title')
                ->rules('required', 'max:500')
                ->sortable(),
            Text::make(__('Author / Researcher'), 'author_name')
                ->nullable()
                ->rules('nullable', 'max:500')
                ->sortable()
                ->help(__('help manuscript author'))
                ->dependsOn(['manuscript_category_id'], function (Text $field, NovaRequest $request, FormData $formData): void {
                    $categoryId = $formData->get('manuscript_category_id');
                    if (! filled($categoryId) && $this->resource?->exists) {
                        $categoryId = $this->resource->manuscript_category_id;
                    }
                    $category = filled($categoryId) ? ManuscriptCategoryModel::find($categoryId) : null;
                    if ($category && $category->is_scholar_group) {
                        $field->help('برای بخش «علما و محققین» توصیه می‌شود نام عالم یا محقق را وارد نمایید.');
                    }
                }),
            Trix::make(__('Description'), 'description')
                ->nullable()
                ->alwaysShow(),
            URL::make(__('External File Link'), 'external_url')
                ->nullable()
                ->rules('nullable', 'url', 'max:1000')
                ->hideFromIndex()
                ->help(__('help manuscript external url')),
            ManuscriptFiles::make(__('Manuscript Files'), 'manuscript_files')
                ->help(__('help manuscript files')),
            Number::make(__('Sort Order'), 'sort_order')
                ->default(0)
                ->rules('integer', 'min:0')
                ->sortable(),
            Boolean::make(__('Published'), 'published')
                ->default(true)
                ->sortable(),
            Number::make(__('Views'), 'views')->exceptOnForms()->sortable(),
            Number::make(__('Downloads'), 'downloads')->exceptOnForms()->sortable(),
            HasMany::make(__('Manuscript File Records'), 'files', ManuscriptFile::class),
        ];
    }

    public function cards(NovaRequest $request): array
    {
        return [];
    }

    public function filters(NovaRequest $request): array
    {
        return [];
    }

    public function lenses(NovaRequest $request): array
    {
        return [];
    }

    public function actions(NovaRequest $request): array
    {
        return [];
    }
}
