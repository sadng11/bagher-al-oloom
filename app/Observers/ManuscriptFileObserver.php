<?php

namespace App\Observers;

use App\Models\ManuscriptFile;
use App\Services\ManuscriptStorageService;

class ManuscriptFileObserver
{
    public function __construct(private readonly ManuscriptStorageService $storageService)
    {
    }

    public function saved(ManuscriptFile $file): void
    {
        if ($file->wasRecentlyCreated || $file->wasChanged(['published', 'file_path', 'thumbnail_path', 'manuscript_id'])) {
            $file->loadMissing('manuscript');
            $this->storageService->syncFileVisibility($file);
        }
    }

    public function deleted(ManuscriptFile $file): void
    {
        $this->storageService->deleteStoredFiles($file);
    }
}
