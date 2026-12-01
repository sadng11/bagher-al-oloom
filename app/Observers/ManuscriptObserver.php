<?php

namespace App\Observers;

use App\Models\Manuscript;
use App\Models\ManuscriptFile;
use App\Services\ManuscriptStorageService;

class ManuscriptObserver
{
    public function __construct(private readonly ManuscriptStorageService $storageService)
    {
    }

    public function updated(Manuscript $manuscript): void
    {
        if (! $manuscript->wasChanged('published')) {
            return;
        }

        $manuscript->files()->with('manuscript')->get()->each(function (ManuscriptFile $file): void {
            $this->storageService->syncFileVisibility($file);
        });
    }

    public function deleting(Manuscript $manuscript): void
    {
        $manuscript->files()->get()->each(function (ManuscriptFile $file): void {
            $this->storageService->deleteStoredFiles($file);
        });
    }
}
