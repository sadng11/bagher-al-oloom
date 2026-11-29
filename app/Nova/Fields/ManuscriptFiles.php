<?php

namespace App\Nova\Fields;

use App\Models\ManuscriptFile;
use App\Services\ManuscriptStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Laravel\Nova\Fields\Field;
use Laravel\Nova\Http\Requests\NovaRequest;

class ManuscriptFiles extends Field
{
    public $component = 'manuscript-files';

    public $fullWidth = true;

    public function __construct($name = null, $attribute = 'manuscript_files', $resolveCallback = null)
    {
        parent::__construct($name ?? __('Manuscript Files'), $attribute, $resolveCallback);
    }

    public function resolve($resource, $attribute = null): void
    {
        $this->resource = $resource;

        if (! $resource || ! $resource->exists) {
            $this->value = [];

            return;
        }

        $this->value = $resource->files()
            ->get()
            ->map(fn (ManuscriptFile $file) => [
                'id' => $file->id,
                'title' => (string) ($file->title ?? ''),
                'original_name' => $file->original_name,
                'file_type' => $file->file_type,
                'extension' => $file->extension,
                'human_size' => $file->human_file_size,
                'dimensions' => ($file->width && $file->height) ? "{$file->width} × {$file->height}" : null,
                'sort_order' => (int) $file->sort_order,
                'published' => (bool) $file->published,
                'thumbnail_url' => $file->file_type === ManuscriptFile::TYPE_IMAGE ? $file->thumbnail_url : null,
                'serve_url' => $file->isEffectivelyPublished() ? $file->serve_url : null,
            ])
            ->values()
            ->all();
    }

    public function getCreationRules(NovaRequest $request): array
    {
        return $this->manuscriptFileRules();
    }

    public function getUpdateRules(NovaRequest $request): array
    {
        return $this->manuscriptFileRules();
    }

    protected function fillAttributeFromRequest(NovaRequest $request, $requestAttribute, $model, $attribute)
    {
        $items = $request->input('manuscript_files', []);
        $files = $request->file('manuscript_files', []);
        $deletedIds = array_values(array_unique(array_filter(array_map(
            'intval',
            (array) $request->input('deleted_manuscript_file_ids', [])
        ))));

        $items = is_array($items) ? $items : [];
        $files = is_array($files) ? $files : [];

        $indices = array_unique(array_merge(array_keys($items), array_keys($files)));
        sort($indices, SORT_NUMERIC);

        foreach ($indices as $index) {
            $row = is_array($items[$index] ?? null) ? $items[$index] : [];
            $uploadedFile = $files[$index]['file'] ?? null;
            $fileId = isset($row['id']) && $row['id'] !== '' ? (int) $row['id'] : null;
            $stagedToken = isset($row['staged_token']) ? trim((string) $row['staged_token']) : '';
            $title = isset($row['title']) ? trim((string) $row['title']) : '';

            if ($fileId === null && $stagedToken === '' && ! ($uploadedFile instanceof UploadedFile) && $title !== '') {
                throw ValidationException::withMessages([
                    "manuscript_files.{$index}.file" => ['برای ثبت عنوان فایل، انتخاب و بارگذاری فایل الزامی است.'],
                    'manuscript_files' => ['برای ثبت عنوان فایل، انتخاب و بارگذاری فایل الزامی است.'],
                ]);
            }
        }

        return function () use ($model, $items, $files, $indices, $deletedIds): void {
            /** @var ManuscriptStorageService $storageService */
            $storageService = app(ManuscriptStorageService::class);

            if ($deletedIds !== []) {
                ManuscriptFile::where('manuscript_id', $model->id)
                    ->whereIn('id', $deletedIds)
                    ->get()
                    ->each(fn (ManuscriptFile $file) => $file->delete());
            }

            $parentPublished = (bool) $model->published;

            foreach ($indices as $position => $index) {
                $row = is_array($items[$index] ?? null) ? $items[$index] : [];
                $uploadedFile = $files[$index]['file'] ?? null;
                $fileId = isset($row['id']) && $row['id'] !== '' ? (int) $row['id'] : null;
                $stagedToken = isset($row['staged_token']) ? trim((string) $row['staged_token']) : '';
                $originalName = isset($row['original_name']) ? trim((string) $row['original_name']) : '';
                $title = isset($row['title']) && trim((string) $row['title']) !== ''
                    ? trim((string) $row['title'])
                    : null;
                $sortOrder = isset($row['sort_order']) && $row['sort_order'] !== ''
                    ? (int) $row['sort_order']
                    : $position;
                $rowPublished = array_key_exists('published', $row)
                    ? filter_var($row['published'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true
                    : true;

                $effectivePublished = $parentPublished && $rowPublished;

                if ($fileId !== null) {
                    $record = ManuscriptFile::where('manuscript_id', $model->id)->find($fileId);
                    if (! $record) {
                        continue;
                    }

                    $record->title = $title;
                    $record->sort_order = $sortOrder;
                    $record->published = $rowPublished;

                    $replacement = $this->persistIncomingFile(
                        $storageService,
                        $stagedToken,
                        $originalName,
                        $uploadedFile,
                        $effectivePublished
                    );

                    if ($replacement !== null) {
                        $storageService->deleteStoredFiles($record);
                        $record->fill($replacement);
                    }

                    $record->save();
                    continue;
                }

                $persisted = $this->persistIncomingFile(
                    $storageService,
                    $stagedToken,
                    $originalName,
                    $uploadedFile,
                    $effectivePublished
                );

                if ($persisted !== null) {
                    ManuscriptFile::create(array_merge($persisted, [
                        'manuscript_id' => $model->id,
                        'title' => $title,
                        'sort_order' => $sortOrder,
                        'published' => $rowPublished,
                    ]));
                }
            }
        };
    }

    public function jsonSerialize(): array
    {
        return array_merge(parent::jsonSerialize(), [
            'acceptedExtensions' => ManuscriptFile::ACCEPTED_EXTENSIONS,
            'chunkSizeBytes' => (int) config('manuscripts.chunk_size_bytes', 1572864),
            'maxFileSizeBytes' => (int) config('manuscripts.max_file_size_bytes', 524288000),
            'chunkUrl' => route('nova.manuscripts.upload_chunk', [], false),
            'completeUrl' => route('nova.manuscripts.upload_complete', [], false),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function persistIncomingFile(
        ManuscriptStorageService $storageService,
        string $stagedToken,
        string $originalName,
        mixed $uploadedFile,
        bool $effectivePublished
    ): ?array {
        if ($stagedToken !== '') {
            return $storageService->commitStagedFile(
                $stagedToken,
                $originalName !== '' ? $originalName : $stagedToken,
                $effectivePublished
            );
        }

        if ($uploadedFile instanceof UploadedFile) {
            return $storageService->storeDirectUpload($uploadedFile, $effectivePublished);
        }

        return null;
    }

    private function manuscriptFileRules(): array
    {
        $mimesRule = 'mimes:' . implode(',', ManuscriptFile::ACCEPTED_EXTENSIONS);

        return [
            'manuscript_files' => ['nullable', 'array'],
            'manuscript_files.*.id' => ['nullable', 'integer'],
            'manuscript_files.*.title' => ['nullable', 'string', 'max:500'],
            'manuscript_files.*.sort_order' => ['nullable', 'integer'],
            'manuscript_files.*.published' => ['nullable', 'boolean'],
            'manuscript_files.*.staged_token' => ['nullable', 'string', 'max:120'],
            'manuscript_files.*.original_name' => ['nullable', 'string', 'max:255'],
            'manuscript_files.*.file' => ['nullable', 'file', $mimesRule, 'max:512000'],
            'deleted_manuscript_file_ids' => ['nullable', 'array'],
            'deleted_manuscript_file_ids.*' => ['integer'],
        ];
    }
}
