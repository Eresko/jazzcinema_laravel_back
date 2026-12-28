<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class FileStorageService
{
    private const TYPE_PATHS = [
        'banner' => 'uploads/slides',
        'banner-film-copy' => 'uploads/posters',
        'video-film-copy' => 'uploads/videos',
    ];

    public function disk(?string $disk = null)
    {
        return Storage::disk($disk ?: config('filesystems.default'));
    }

    public function directoryForType(?string $type): ?string
    {
        return $type ? (self::TYPE_PATHS[$type] ?? null) : null;
    }

    public function putUploadedFile(string $path, UploadedFile $file, ?string $disk = null): string
    {
        $path = $this->normalizePath($path);
        $stored = $this->disk($disk)->putFileAs(dirname($path) === '.' ? '' : dirname($path), $file, basename($path));
        if ($stored === false) {
            throw new InvalidArgumentException('Unable to store uploaded file: '.$path);
        }
        return $this->normalizePath($stored);
    }

    public function put(string $path, $contents, ?string $disk = null): string
    {
        $path = $this->normalizePath($path);
        if (!$this->disk($disk)->put($path, $contents, ['visibility' => 'public'])) {
            throw new InvalidArgumentException('Unable to store file: '.$path);
        }
        return $path;
    }

    public function putStream(string $path, $stream, ?string $disk = null): string
    {
        $path = $this->normalizePath($path);
        if (!$this->disk($disk)->writeStream($path, $stream)) {
            throw new InvalidArgumentException('Unable to stream file: '.$path);
        }
        return $path;
    }

    public function path(string $path, ?string $type = null): string
    {
        $path = $this->normalizePath($path);
        if ($type && strpos($path, '/') === false) {
            return $this->directoryForType($type).'/'.$path;
        }
        return $path;
    }

    public function safePath(string $path, ?string $type = null): string
    {
        $path = $this->path($path, $type);
        if (strpos($path, 'uploads/') === 0) {
            return $path;
        }
        if (strpos($path, 'img/banner-film-copy/') === 0) {
            return 'uploads/posters/'.substr($path, strlen('img/banner-film-copy/'));
        }
        if (strpos($path, 'img/banner/') === 0) {
            return 'uploads/slides/'.substr($path, strlen('img/banner/'));
        }
        if (strpos($path, 'img/video-film-copy/') === 0) {
            return 'uploads/videos/'.substr($path, strlen('img/video-film-copy/'));
        }
        return $path;
    }

    public function delete(?string $path, ?string $disk = null): bool
    {
        return $path ? $this->disk($disk)->delete($this->normalizePath($path)) : false;
    }

    public function url(?string $path, ?string $disk = null): ?string
    {
        return $path ? $this->disk($disk)->url($this->normalizePath($path)) : null;
    }

    public function normalizePath(string $path): string
    {
        $path = trim($path);
        if ($path === '') return $path;
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            $publicUrl = rtrim((string) config('filesystems.disks.s3.url'), '/');
            if ($publicUrl !== '' && strpos($path, $publicUrl.'/') === 0) {
                $path = substr($path, strlen($publicUrl) + 1);
            } else {
                $parsed = parse_url($path);
                $path = isset($parsed['path']) ? ltrim($parsed['path'], '/') : $path;
            }
        }
        $path = ltrim($path, '/');
        if (strpos($path, 'storage/') === 0) $path = substr($path, 8);
        if (strpos($path, 'public/') === 0) $path = substr($path, 7);
        return $path;
    }
}
