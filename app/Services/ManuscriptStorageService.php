<?php

namespace App\Services;

use App\Models\ManuscriptFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class ManuscriptStorageService
{
    private const MAX_GD_PIXELS = 25000000; // ~25MP safety cap for shared-host GD memory
    private const THUMB_MAX_DIMENSION = 520;
    private const THUMB_QUALITY = 80;

    /**
     * Allowed MIME types mapped per extension for strict content verification.
     *
     * @var array<string, array<int, string>>
     */
    private const EXTENSION_MIME_MAP = [
        'pdf' => ['application/pdf', 'application/x-pdf'],
        'jpg' => ['image/jpeg', 'image/pjpeg'],
        'jpeg' => ['image/jpeg', 'image/pjpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'gif' => ['image/gif'],
        'bmp' => ['image/bmp', 'image/x-ms-bmp', 'image/x-bmp'],
        'doc' => ['application/msword', 'application/vnd.ms-office', 'application/x-ole-storage', 'application/CDFV2'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/x-zip-compressed',
            'application/octet-stream',
        ],
    ];

    /**
     * Ensure .htaccess security files exist on manuscript disks.
     */
    public function ensureSecurityFiles(): void
    {
        $publicDisk = Storage::disk('manuscripts');
        if (! $publicDisk->exists('.htaccess')) {
            $publicDisk->put('.htaccess', implode("\n", [
                'Options -Indexes',
                '<IfModule mod_php.c>',
                '    php_flag engine off',
                '</IfModule>',
                '<FilesMatch "\.(php|phtml|php3|php4|php5|phar|pl|py|jsp|asp|sh|cgi)$">',
                '    Require all denied',
                '</FilesMatch>',
            ]) . "\n");
        }

        $privateDisk = Storage::disk('manuscripts_private');
        if (! $privateDisk->exists('.htaccess')) {
            $privateDisk->put('.htaccess', implode("\n", [
                'Options -Indexes',
                '<IfModule mod_authz_core.c>',
                '    Require all denied',
                '</IfModule>',
                '<IfModule !mod_authz_core.c>',
                '    Deny from all',
                '</IfModule>',
            ]) . "\n");
        }
    }

    /**
     * Store one incoming upload chunk into private temporary storage.
     */
    public function storeChunk(string $uploadId, int $chunkIndex, UploadedFile $chunk): void
    {
        $this->ensureSecurityFiles();
        $this->cleanupExpiredStaging();

        $privateDisk = Storage::disk('manuscripts_private');
        $chunkDir = $this->chunkDirectory($uploadId);
        $privateDisk->makeDirectory($chunkDir);

        $stream = fopen($chunk->getRealPath(), 'rb');
        if ($stream === false) {
            throw ValidationException::withMessages([
                'chunk' => ['امکان خواندن تکه فایل وجود ندارد.'],
            ]);
        }

        try {
            $privateDisk->writeStream("{$chunkDir}/{$chunkIndex}.part", $stream);
        } finally {
            fclose($stream);
        }
    }

    /**
     * Assemble all chunks using constant-memory streaming, validate content, and stage for form attach.
     *
     * @return array{
     *     staged_token: string,
     *     original_name: string,
     *     file_type: string,
     *     extension: string,
     *     mime_type: string,
     *     file_size: int
     * }
     */
    public function assembleChunks(string $uploadId, int $totalChunks, string $originalName): array
    {
        $this->ensureSecurityFiles();

        $privateDisk = Storage::disk('manuscripts_private');
        $chunkDir = $this->chunkDirectory($uploadId);

        for ($i = 0; $i < $totalChunks; $i++) {
            if (! $privateDisk->exists("{$chunkDir}/{$i}.part")) {
                throw ValidationException::withMessages([
                    'total_chunks' => ["تکه شماره {$i} یافت نشد. لطفاً دوباره تلاش کنید."],
                ]);
            }
        }

        $extension = $this->extractSafeExtension($originalName);
        $fileType = ManuscriptFile::resolveFileType($extension);

        if ($fileType === null) {
            $privateDisk->deleteDirectory($chunkDir);
            throw ValidationException::withMessages([
                'filename' => ['فرمت فایل مجاز نیست. فقط PDF، تصاویر و فایل‌های Word پشتیبانی می‌شوند.'],
            ]);
        }

        $stagedToken = Str::uuid()->toString() . '.' . $extension;
        $stagedRelativePath = '_staged/' . $stagedToken;
        $privateDisk->makeDirectory('_staged');
        $stagedAbsolutePath = $privateDisk->path($stagedRelativePath);

        $maxBytes = (int) config('manuscripts.max_file_size_bytes', 524288000);
        $assembledSize = 0;

        $out = fopen($stagedAbsolutePath, 'wb');
        if ($out === false) {
            throw ValidationException::withMessages([
                'upload_id' => ['خطا در ایجاد فایل موقت روی سرور.'],
            ]);
        }

        try {
            for ($i = 0; $i < $totalChunks; $i++) {
                $partPath = "{$chunkDir}/{$i}.part";
                $partStream = $privateDisk->readStream($partPath);
                if ($partStream === false) {
                    throw ValidationException::withMessages([
                        'upload_id' => ['خطا در خواندن تکه‌های فایل.'],
                    ]);
                }

                try {
                    $copied = stream_copy_to_stream($partStream, $out);
                    if ($copied === false) {
                        throw ValidationException::withMessages([
                            'upload_id' => ['خطا در تجمیع تکه‌های فایل.'],
                        ]);
                    }
                    $assembledSize += $copied;
                } finally {
                    fclose($partStream);
                }

                if ($assembledSize > $maxBytes) {
                    throw ValidationException::withMessages([
                        'upload_id' => ['حجم فایل از حد مجاز بیشتر است.'],
                    ]);
                }
            }
        } catch (\Throwable $e) {
            fclose($out);
            $privateDisk->delete($stagedRelativePath);
            $privateDisk->deleteDirectory($chunkDir);
            throw $e;
        }

        fclose($out);
        $privateDisk->deleteDirectory($chunkDir);

        try {
            $verified = $this->validateFileContent($stagedAbsolutePath, $extension);
        } catch (\Throwable $e) {
            $privateDisk->delete($stagedRelativePath);
            throw $e;
        }

        return [
            'staged_token' => $stagedToken,
            'original_name' => $this->sanitizeOriginalFilename($originalName, $extension),
            'file_type' => $fileType,
            'extension' => $extension,
            'mime_type' => $verified['mime_type'],
            'file_size' => $assembledSize,
        ];
    }

    /**
     * Move a staged file (from chunk upload) into permanent storage without altering original bytes.
     *
     * @return array<string, mixed>
     */
    public function commitStagedFile(string $stagedToken, string $originalName, bool $isPublished): array
    {
        if (! $this->isValidStagedToken($stagedToken)) {
            throw ValidationException::withMessages([
                'manuscript_files' => ['توکن فایل آپلودشده نامعتبر است.'],
            ]);
        }

        $privateDisk = Storage::disk('manuscripts_private');
        $stagedRelativePath = '_staged/' . $stagedToken;

        if (! $privateDisk->exists($stagedRelativePath)) {
            throw ValidationException::withMessages([
                'manuscript_files' => ['فایل موقت آپلودشده منقضی یا حذف شده است. لطفاً مجدداً بارگذاری کنید.'],
            ]);
        }

        $stagedAbsolutePath = $privateDisk->path($stagedRelativePath);
        $extension = $this->extractSafeExtension($stagedToken);

        $attributes = $this->storeFromAbsolutePath(
            $stagedAbsolutePath,
            $this->sanitizeOriginalFilename($originalName, $extension),
            $extension,
            $isPublished
        );

        $privateDisk->delete($stagedRelativePath);

        return $attributes;
    }

    /**
     * Store a directly uploaded small file without altering original bytes.
     *
     * @return array<string, mixed>
     */
    public function storeDirectUpload(UploadedFile $uploadedFile, bool $isPublished): array
    {
        $originalName = $uploadedFile->getClientOriginalName() ?: ('file.' . ($uploadedFile->getClientOriginalExtension() ?: 'bin'));
        $extension = $this->extractSafeExtension($originalName);
        $realPath = $uploadedFile->getRealPath();

        if (! $realPath || ! is_file($realPath)) {
            throw ValidationException::withMessages([
                'manuscript_files' => ['فایل ارسالی قابل خواندن نیست.'],
            ]);
        }

        return $this->storeFromAbsolutePath(
            $realPath,
            $this->sanitizeOriginalFilename($originalName, $extension),
            $extension,
            $isPublished
        );
    }

    /**
     * Move stored file & thumbnail between public and private disks based on effective publish state.
     */
    public function syncFileVisibility(ManuscriptFile $file): void
    {
        $this->ensureSecurityFiles();

        $targetDisk = $file->storageDisk();
        $otherDisk = $targetDisk === 'manuscripts' ? 'manuscripts_private' : 'manuscripts';

        foreach (array_filter([$file->file_path, $file->thumbnail_path]) as $relativePath) {
            if (Storage::disk($targetDisk)->exists($relativePath)) {
                continue;
            }

            if (! Storage::disk($otherDisk)->exists($relativePath)) {
                continue;
            }

            $stream = Storage::disk($otherDisk)->readStream($relativePath);
            if ($stream === false) {
                continue;
            }

            try {
                Storage::disk($targetDisk)->writeStream($relativePath, $stream);
            } finally {
                fclose($stream);
            }

            Storage::disk($otherDisk)->delete($relativePath);
        }
    }

    /**
     * Delete all stored artifacts for a ManuscriptFile across both disks.
     */
    public function deleteStoredFiles(ManuscriptFile $file): void
    {
        foreach (['manuscripts', 'manuscripts_private'] as $diskName) {
            $disk = Storage::disk($diskName);
            foreach (array_filter([$file->file_path, $file->thumbnail_path]) as $path) {
                if ($disk->exists($path)) {
                    $disk->delete($path);
                }
            }
        }
    }

    /**
     * Core original-preserving persistence from a local file path.
     *
     * @return array<string, mixed>
     */
    private function storeFromAbsolutePath(
        string $sourceAbsolutePath,
        string $originalName,
        string $extension,
        bool $isPublished
    ): array {
        $this->ensureSecurityFiles();

        $fileType = ManuscriptFile::resolveFileType($extension);
        if ($fileType === null) {
            throw ValidationException::withMessages([
                'manuscript_files' => ['فرمت فایل مجاز نیست.'],
            ]);
        }

        $verified = $this->validateFileContent($sourceAbsolutePath, $extension);
        $fileSize = (int) filesize($sourceAbsolutePath);
        $targetDiskName = $isPublished ? 'manuscripts' : 'manuscripts_private';
        $targetDisk = Storage::disk($targetDiskName);

        $uuid = Str::uuid()->toString();
        $subDir = match ($fileType) {
            ManuscriptFile::TYPE_PDF => 'pdfs',
            ManuscriptFile::TYPE_IMAGE => 'images',
            default => 'docs',
        };

        $relativePath = "{$subDir}/{$uuid}.{$extension}";
        $readStream = fopen($sourceAbsolutePath, 'rb');
        if ($readStream === false) {
            throw ValidationException::withMessages([
                'manuscript_files' => ['خطا در خواندن فایل جهت ذخیره‌سازی.'],
            ]);
        }

        try {
            $targetDisk->writeStream($relativePath, $readStream);
        } finally {
            fclose($readStream);
        }

        $width = null;
        $height = null;
        $thumbnailPath = null;

        if ($fileType === ManuscriptFile::TYPE_IMAGE) {
            $imageInfo = @getimagesize($sourceAbsolutePath);
            if (is_array($imageInfo)) {
                $width = (int) $imageInfo[0];
                $height = (int) $imageInfo[1];
                $thumbnailPath = $this->tryCreateLightweightThumbnail(
                    $sourceAbsolutePath,
                    $targetDiskName,
                    $uuid,
                    $width,
                    $height,
                    (int) ($imageInfo[2] ?? 0)
                );
            }
        }

        return [
            'file_type' => $fileType,
            'file_path' => $relativePath,
            'thumbnail_path' => $thumbnailPath,
            'original_name' => $originalName,
            'mime_type' => $verified['mime_type'],
            'extension' => $extension,
            'file_size' => $fileSize,
            'width' => $width,
            'height' => $height,
        ];
    }

    /**
     * Create a lightweight thumbnail without ever touching or degrading the original image.
     */
    private function tryCreateLightweightThumbnail(
        string $sourceAbsolutePath,
        string $targetDiskName,
        string $uuid,
        int $width,
        int $height,
        int $imageType
    ): ?string {
        if ($width <= 0 || $height <= 0 || ($width * $height) > self::MAX_GD_PIXELS) {
            return null;
        }

        $contents = @file_get_contents($sourceAbsolutePath);
        if ($contents === false) {
            return null;
        }

        $gd = @imagecreatefromstring($contents);
        unset($contents);

        if ($gd === false) {
            return null;
        }

        try {
            if ($width <= self::THUMB_MAX_DIMENSION && $height <= self::THUMB_MAX_DIMENSION) {
                $thumbWidth = $width;
                $thumbHeight = $height;
            } elseif ($width >= $height) {
                $thumbWidth = self::THUMB_MAX_DIMENSION;
                $thumbHeight = max(1, (int) round($height * (self::THUMB_MAX_DIMENSION / $width)));
            } else {
                $thumbHeight = self::THUMB_MAX_DIMENSION;
                $thumbWidth = max(1, (int) round($width * (self::THUMB_MAX_DIMENSION / $height)));
            }

            $canvas = imagecreatetruecolor($thumbWidth, $thumbHeight);
            if ($canvas === false) {
                return null;
            }

            try {
                $hasAlpha = in_array($imageType, [IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true);
                if ($hasAlpha) {
                    imagealphablending($canvas, false);
                    imagesavealpha($canvas, true);
                    $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
                    imagefilledrectangle($canvas, 0, 0, $thumbWidth, $thumbHeight, $transparent);
                } else {
                    $white = imagecolorallocate($canvas, 255, 255, 255);
                    imagefilledrectangle($canvas, 0, 0, $thumbWidth, $thumbHeight, $white);
                }

                imagecopyresampled($canvas, $gd, 0, 0, 0, 0, $thumbWidth, $thumbHeight, $width, $height);

                $format = function_exists('imagewebp') ? 'webp' : ($hasAlpha ? 'png' : 'jpg');
                ob_start();
                if ($format === 'webp') {
                    imagewebp($canvas, null, self::THUMB_QUALITY);
                } elseif ($format === 'png') {
                    imagepng($canvas, null, 6);
                } else {
                    imagejpeg($canvas, null, self::THUMB_QUALITY);
                }
                $bytes = (string) ob_get_clean();

                if ($bytes === '') {
                    return null;
                }

                $thumbPath = "thumbs/{$uuid}_thumb.{$format}";
                Storage::disk($targetDiskName)->put($thumbPath, $bytes);

                return $thumbPath;
            } finally {
                unset($canvas);
            }
        } finally {
            unset($gd);
        }
    }

    /**
     * Validate actual file MIME / magic bytes against the claimed extension.
     *
     * @return array{mime_type: string}
     */
    private function validateFileContent(string $absolutePath, string $extension): array
    {
        $allowedMimes = self::EXTENSION_MIME_MAP[$extension] ?? null;
        if ($allowedMimes === null) {
            throw ValidationException::withMessages([
                'manuscript_files' => ['فرمت فایل مجاز نیست.'],
            ]);
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo ? (string) finfo_file($finfo, $absolutePath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        if ($detectedMime === '' || ! in_array($detectedMime, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'manuscript_files' => ['محتوای فایل با پسوند آن مطابقت ندارد یا مجاز نیست.'],
            ]);
        }

        if ($extension === 'pdf') {
            $handle = fopen($absolutePath, 'rb');
            $header = $handle ? (string) fread($handle, 1024) : '';
            if ($handle) {
                fclose($handle);
            }
            if (! str_contains($header, '%PDF-')) {
                throw ValidationException::withMessages([
                    'manuscript_files' => ['فایل PDF معتبر نیست.'],
                ]);
            }
        }

        if ($extension === 'docx') {
            $zip = new ZipArchive();
            if ($zip->open($absolutePath) !== true) {
                throw ValidationException::withMessages([
                    'manuscript_files' => ['فایل Word (.docx) معتبر نیست.'],
                ]);
            }
            $hasWordStructure = $zip->locateName('[Content_Types].xml') !== false
                && $zip->locateName('word/document.xml') !== false;
            $zip->close();

            if (! $hasWordStructure) {
                throw ValidationException::withMessages([
                    'manuscript_files' => ['فایل ارسالی یک سند معتبر Word (.docx) نیست.'],
                ]);
            }
        }

        $canonicalMime = match ($extension) {
            'pdf' => 'application/pdf',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc' => 'application/msword',
            default => $detectedMime,
        };

        return ['mime_type' => $canonicalMime];
    }

    private function extractSafeExtension(string $filename): string
    {
        return strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));
    }

    private function sanitizeOriginalFilename(string $originalName, string $extension): string
    {
        $base = trim((string) pathinfo($originalName, PATHINFO_FILENAME));
        $base = preg_replace('/[\\\\\/\x00-\x1F\x7F]+/u', '-', $base) ?? '';
        $base = trim($base, " .-\t\n\r");
        if ($base === '') {
            $base = 'document';
        }

        return Str::limit($base, 180, '') . '.' . $extension;
    }

    private function chunkDirectory(string $uploadId): string
    {
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $uploadId)) {
            throw ValidationException::withMessages([
                'upload_id' => ['شناسه آپلود نامعتبر است.'],
            ]);
        }

        return '_chunks/' . strtolower($uploadId);
    }

    private function isValidStagedToken(string $token): bool
    {
        $extPattern = implode('|', ManuscriptFile::ACCEPTED_EXTENSIONS);

        return (bool) preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.(' . $extPattern . ')$/i',
            $token
        );
    }

    private function cleanupExpiredStaging(): void
    {
        $ttlSeconds = max(1, (int) config('manuscripts.chunk_ttl_hours', 12)) * 3600;
        $cutoff = time() - $ttlSeconds;
        $privateDisk = Storage::disk('manuscripts_private');

        foreach (['_chunks', '_staged'] as $rootDir) {
            if (! $privateDisk->exists($rootDir)) {
                continue;
            }

            foreach ($privateDisk->directories($rootDir) as $dir) {
                $fullDir = $privateDisk->path($dir);
                $mtime = @filemtime($fullDir);
                if ($mtime !== false && $mtime < $cutoff) {
                    $privateDisk->deleteDirectory($dir);
                }
            }

            foreach ($privateDisk->files($rootDir) as $file) {
                $mtime = $privateDisk->lastModified($file);
                if ($mtime < $cutoff) {
                    $privateDisk->delete($file);
                }
            }
        }
    }
}
