<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ManuscriptStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ManuscriptChunkUploadController extends Controller
{
    public function __construct(private readonly ManuscriptStorageService $storageService)
    {
    }

    /**
     * Store a single small file chunk (< 3 MB) into private temporary storage.
     */
    public function uploadChunk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'upload_id' => ['required', 'uuid'],
            'chunk_index' => ['required', 'integer', 'min:0', 'max:2000'],
            'chunk' => ['required', 'file', 'max:3072'],
        ]);

        $this->storageService->storeChunk(
            $validated['upload_id'],
            (int) $validated['chunk_index'],
            $request->file('chunk')
        );

        return response()->json([
            'ok' => true,
            'chunk_index' => (int) $validated['chunk_index'],
        ]);
    }

    /**
     * Assemble uploaded chunks via streaming, verify MIME/content, and return a staged token.
     */
    public function completeUpload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'upload_id' => ['required', 'uuid'],
            'total_chunks' => ['required', 'integer', 'min:1', 'max:2000'],
            'filename' => ['required', 'string', 'max:255'],
        ]);

        $staged = $this->storageService->assembleChunks(
            $validated['upload_id'],
            (int) $validated['total_chunks'],
            $validated['filename']
        );

        return response()->json([
            'ok' => true,
            'file' => $staged,
        ]);
    }
}
