<?php

namespace App\Services\Storage;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * R2StorageService — Cloudflare R2 file management.
 *
 * Uses Laravel's Storage facade with the 'r2' disk (S3-compatible).
 * All credentials are in .env — never exposed to the frontend.
 * Presigned URLs are time-limited for secure downloads.
 */
class R2StorageService
{
    private string $disk = 'r2';

    /**
     * Upload a past paper or educational resource to R2.
     *
     * @param  UploadedFile  $file
     * @param  string        $folder   e.g. 'past-papers/gce-ol/mathematics/2024'
     * @return array         {path: string, url: string, size: int, mime: string}
     */
    public function upload(UploadedFile $file, string $folder): array
    {
        $this->validateFile($file);

        // Generate a unique, non-guessable filename
        $extension = $file->getClientOriginalExtension();
        $filename  = Str::uuid() . '.' . $extension;
        $path      = "{$folder}/{$filename}";

        Storage::disk($this->disk)->putFileAs(
            $folder,
            $file,
            $filename,
            ['visibility' => 'private']  // Never public — always use presigned URLs
        );

        return [
            'path'          => $path,
            'size'          => $file->getSize(),
            'mime_type'     => $file->getMimeType(),
            'original_name' => $file->getClientOriginalName(),
            'disk'          => $this->disk,
        ];
    }

    /**
     * Generate a presigned URL for time-limited secure file access.
     * Student downloads use this — never expose the raw R2 object URL.
     *
     * @param  string  $path       The R2 object path
     * @param  int     $expiry     Seconds until URL expires (default: 1 hour)
     * @return string  Presigned URL
     */
    public function presignedUrl(string $path, int $expiry = null): string
    {
        $expiry = $expiry ?? config('filesystems.disks.r2.url_expiry', 3600);

        return Storage::disk($this->disk)
            ->temporaryUrl($path, now()->addSeconds($expiry));
    }

    /**
     * Delete a file from R2.
     */
    public function delete(string $path): bool
    {
        return Storage::disk($this->disk)->delete($path);
    }

    /**
     * Check if a file exists in R2.
     */
    public function exists(string $path): bool
    {
        return Storage::disk($this->disk)->exists($path);
    }

    /**
     * File validation — enforce type and size limits.
     * Throws \InvalidArgumentException on failure.
     */
    private function validateFile(UploadedFile $file): void
    {
        $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
        $maxSizeKb    = config('filesystems.upload_max_size_kb', 51200); // 50 MB default

        if (!in_array($file->getMimeType(), $allowedMimes)) {
            throw new \InvalidArgumentException(
                'File type not allowed. Accepted: PDF, JPEG, PNG, WebP.'
            );
        }

        if ($file->getSize() > $maxSizeKb * 1024) {
            throw new \InvalidArgumentException(
                "File exceeds maximum size of {$maxSizeKb} KB."
            );
        }
    }

    /**
     * Build a standard R2 folder path for past papers.
     * Example: past-papers/gce-ol/mathematics/2024
     */
    public static function pastPaperPath(string $examSystem, string $subject, int $year): string
    {
        return 'past-papers/'
            . Str::slug($examSystem) . '/'
            . Str::slug($subject) . '/'
            . $year;
    }
}
