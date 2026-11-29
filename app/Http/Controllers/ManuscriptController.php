<?php

namespace App\Http\Controllers;

use App\Models\Manuscript;
use App\Models\ManuscriptCategory;
use App\Models\ManuscriptFile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ManuscriptController extends Controller
{
    /**
     * Display the 5 canonical manuscript categories (4 main scholars + Scholars & Researchers).
     */
    public function index(): View
    {
        $categories = ManuscriptCategory::query()
            ->ordered()
            ->withCount('publishedManuscripts')
            ->get();

        return view('site.manuscripts.index', [
            'categories' => $categories,
        ]);
    }

    /**
     * Display published manuscripts inside a specific category with search and sorting.
     */
    public function category(Request $request, ManuscriptCategory $category): View
    {
        $rawSearch = $request->query('q', '');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $allowedSortFields = ['id', 'title', 'author_name', 'views', 'downloads', 'sort_order'];
        $rawSort = $request->query('sort', '-id');
        $trimmedSort = is_string($rawSort) ? trim($rawSort) : '';

        $hasSign = str_starts_with($trimmedSort, '-') || str_starts_with($trimmedSort, '+');
        $candidatePrefix = str_starts_with($trimmedSort, '-') ? '-' : '+';
        $candidateField = $hasSign ? substr($trimmedSort, 1) : $trimmedSort;

        if (! in_array($candidateField, $allowedSortFields, true)) {
            $sort = '-id';
            $sortDirection = 'desc';
            $sortField = 'id';
        } else {
            $sort = $candidatePrefix . $candidateField;
            $sortDirection = $candidatePrefix === '-' ? 'desc' : 'asc';
            $sortField = $candidateField;
        }

        $manuscripts = Manuscript::getPublicForCategory(
            $category,
            $search !== '' ? $search : null,
            $sortField,
            $sortDirection
        )->withQueryString();

        return view('site.manuscripts.category', [
            'category' => $category,
            'data' => $manuscripts,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    /**
     * Display a published manuscript with inline PDF reader, image gallery, and downloads.
     */
    public function show(Request $request, Manuscript $manuscript): View
    {
        abort_unless($manuscript->published, 404);

        $sessionKey = 'viewed_manuscript_' . $manuscript->id;
        if (! $request->session()->has($sessionKey)) {
            $manuscript->increment('views');
            $request->session()->put($sessionKey, true);
        }

        $manuscript->load(['category', 'publishedFiles']);

        $pdfFiles = $manuscript->publishedFiles
            ->where('file_type', ManuscriptFile::TYPE_PDF)
            ->values();
        $imageFiles = $manuscript->publishedFiles
            ->where('file_type', ManuscriptFile::TYPE_IMAGE)
            ->values();
        $documentFiles = $manuscript->publishedFiles
            ->where('file_type', ManuscriptFile::TYPE_DOCUMENT)
            ->values();

        return view('site.manuscripts.show', [
            'manuscript' => $manuscript,
            'category' => $manuscript->category,
            'pdfFiles' => $pdfFiles,
            'imageFiles' => $imageFiles,
            'documentFiles' => $documentFiles,
        ]);
    }

    /**
     * Serve an effectively published manuscript file inline (via LiteSpeed internal redirect or Range-capable response).
     */
    public function serveFile(Request $request, Manuscript $manuscript, ManuscriptFile $file): Response|BinaryFileResponse
    {
        $this->authorizePublicFile($manuscript, $file);

        return $this->deliverFile($request, $file, inline: true);
    }

    /**
     * Download an effectively published manuscript file and increment the manuscript's download counter.
     */
    public function downloadFile(Request $request, Manuscript $manuscript, ManuscriptFile $file): Response|BinaryFileResponse
    {
        $this->authorizePublicFile($manuscript, $file);

        $manuscript->increment('downloads');

        return $this->deliverFile($request, $file, inline: false);
    }

    private function authorizePublicFile(Manuscript $manuscript, ManuscriptFile $file): void
    {
        abort_unless(
            $file->manuscript_id === $manuscript->id
                && $manuscript->published
                && $file->published,
            404
        );

        abort_unless(
            Storage::disk('manuscripts')->exists($file->file_path),
            404
        );
    }

    private function deliverFile(Request $request, ManuscriptFile $file, bool $inline): Response|BinaryFileResponse
    {
        $mimeType = $file->mime_type ?: 'application/octet-stream';
        $disposition = $inline
            ? 'inline'
            : $this->buildContentDisposition($file->original_name, false);

        if ($this->shouldUseLiteSpeed($request)) {
            $prefix = rtrim((string) config('manuscripts.litespeed_prefix', '/storage/manuscripts'), '/');
            $internalLocation = $prefix . '/' . ltrim($file->file_path, '/');

            return response('', 200, [
                'X-LiteSpeed-Location' => $internalLocation,
                'Content-Type' => $mimeType,
                'Content-Disposition' => $disposition,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        $absolutePath = Storage::disk('manuscripts')->path($file->file_path);

        return response()->file($absolutePath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => $disposition,
            'X-Content-Type-Options' => 'nosniff',
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    private function shouldUseLiteSpeed(Request $request): bool
    {
        $mode = strtolower((string) config('manuscripts.serve_mode', 'auto'));

        if ($mode === 'litespeed') {
            return true;
        }

        if ($mode === 'php') {
            return false;
        }

        $serverSoftware = (string) $request->server('SERVER_SOFTWARE', '');

        return stripos($serverSoftware, 'litespeed') !== false;
    }

    private function buildContentDisposition(string $filename, bool $inline): string
    {
        $type = $inline ? 'inline' : 'attachment';
        $asciiFallback = preg_replace('/[^\x20-\x7E]/', '_', $filename) ?: 'document';
        $asciiFallback = str_replace(['"', '\\'], '_', $asciiFallback);
        $utf8Encoded = rawurlencode($filename);

        return "{$type}; filename=\"{$asciiFallback}\"; filename*=UTF-8''{$utf8Encoded}";
    }
}
