<?php

namespace App\Nova;

use App\Models\ManuscriptFile as ManuscriptFileModel;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

class ManuscriptFile extends Resource
{
    public static $model = ManuscriptFileModel::class;

    public static $search = [
        'id', 'title', 'original_name', 'extension',
    ];

    public static function label(): string
    {
        return __('Manuscript File Records');
    }

    public static function singularLabel(): string
    {
        return __('Manuscript File');
    }

    public function title(): string
    {
        return $this->resource?->display_title ?? (__('Manuscript File') . ' #' . $this->id);
    }

    public static function authorizedToCreate(Request $request): bool
    {
        // Files are uploaded via the parent Manuscript resource with chunked upload support.
        return false;
    }

    public function fields(NovaRequest $request): array
    {
        return [
            ID::make(__('ID'), 'id')->sortable(),
            BelongsTo::make(__('Manuscript'), 'manuscript', Manuscript::class)
                ->exceptOnForms()
                ->sortable(),
            Select::make(__('File Type'), 'file_type')
                ->options(ManuscriptFileModel::typeLabels())
                ->displayUsingLabels()
                ->readonly()
                ->sortable(),
            Text::make(__('Title'), 'title')
                ->nullable()
                ->rules('nullable', 'max:500')
                ->sortable(),
            Text::make(__('Original File Name'), 'original_name')
                ->readonly()
                ->sortable(),
            Text::make(__('File Size'), function () {
                return $this->resource?->human_file_size ?? '—';
            })->exceptOnForms(),
            Text::make(__('Dimensions'), function () {
                return ($this->width && $this->height) ? "{$this->width} × {$this->height}" : '—';
            })->onlyOnDetail(),
            Number::make(__('Sort Order'), 'sort_order')
                ->default(0)
                ->rules('integer', 'min:0')
                ->sortable(),
            Boolean::make(__('Published'), 'published')
                ->default(true)
                ->sortable(),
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
