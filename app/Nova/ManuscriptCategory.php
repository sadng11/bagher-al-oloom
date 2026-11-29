<?php

namespace App\Nova;

use App\Models\ManuscriptCategory as ManuscriptCategoryModel;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class ManuscriptCategory extends Resource
{
    public static $model = ManuscriptCategoryModel::class;

    public static $title = 'title';

    public static $search = [
        'id', 'title', 'short_title', 'slug',
    ];

    public static function label(): string
    {
        return __('Manuscript Categories');
    }

    public static function singularLabel(): string
    {
        return __('Manuscript Category');
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        return parent::indexQuery($request, $query)->orderBy('sort_order');
    }

    public static function relatableQuery(NovaRequest $request, $query)
    {
        return parent::relatableQuery($request, $query)->orderBy('sort_order');
    }

    public static function authorizedToCreate(Request $request): bool
    {
        return false;
    }

    public function authorizedToDelete(Request $request): bool
    {
        return false;
    }

    public function authorizedToReplicate(Request $request): bool
    {
        return false;
    }

    public function fields(NovaRequest $request): array
    {
        return [
            ID::make(__('ID'), 'id')->sortable(),
            Text::make(__('Title'), 'title')
                ->rules('required', 'max:255')
                ->sortable(),
            Text::make(__('Short Title'), 'short_title')
                ->rules('required', 'max:120')
                ->sortable(),
            Boolean::make(__('Scholars Group'), 'is_scholar_group')
                ->exceptOnForms()
                ->sortable(),
            Number::make(__('Sort Order'), 'sort_order')
                ->rules('required', 'integer', 'min:1')
                ->sortable(),
            Textarea::make(__('Description'), 'description')
                ->nullable()
                ->hideFromIndex(),
            HasMany::make(__('Manuscripts'), 'manuscripts', Manuscript::class),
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
