<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StoredEvidence extends Model
{
    protected $table = 'stored_evidences';

    protected $fillable = [
        'disk_path',
        'original_name',
        'mime_type',
        'size_bytes',
        'content_base64',
    ];

    public static function storeUploadedFile(UploadedFile $file, string $directory, string $disk): string
    {
        $realPath = $file->getRealPath() ?: $file->getPathname();
        $rawBytes = (is_string($realPath) && is_file($realPath)) ? @file_get_contents($realPath) : false;

        $storedPath = false;
        try {
            $storedPath = $file->store($directory, $disk);
        } catch (\Throwable) {
            $storedPath = false;
        }

        if (! is_string($storedPath) || $storedPath === '') {
            $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $storedPath = trim($directory, '/') . '/' . Str::random(40) . '.' . $ext;
        }

        if (is_string($rawBytes) && $rawBytes !== '' && self::tableReady()) {
            self::updateOrCreate(
                ['disk_path' => $storedPath],
                [
                    'original_name' => $file->getClientOriginalName() ?: basename($storedPath),
                    'mime_type' => self::detectSafeMime($file),
                    'size_bytes' => strlen($rawBytes),
                    'content_base64' => base64_encode($rawBytes),
                ]
            );
        }

        return $storedPath;
    }

    public static function removeByPath(?string $path, ?string $disk = null): void
    {
        if (! $path) {
            return;
        }

        $targetDisk = $disk ?: config('filesystems.evidence_disk', 'public');
        try {
            if (Storage::disk($targetDisk)->exists($path)) {
                Storage::disk($targetDisk)->delete($path);
            }
        } catch (\Throwable) {
            // Abaikan bila direktori sementara serverless sudah dibersihkan.
        }

        if (self::tableReady()) {
            self::where('disk_path', $path)->delete();
        }
    }

    public static function findByPath(?string $path): ?self
    {
        if (! $path || ! self::tableReady()) {
            return null;
        }

        return self::where('disk_path', $path)->first();
    }

    private static function tableReady(): bool
    {
        try {
            return Schema::hasTable('stored_evidences');
        } catch (\Throwable) {
            return false;
        }
    }

    private static function detectSafeMime(UploadedFile $file): string
    {
        $ext = strtolower($file->getClientOriginalExtension());

        return match ($ext) {
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            default => $file->getMimeType() ?: 'application/octet-stream',
        };
    }
}
