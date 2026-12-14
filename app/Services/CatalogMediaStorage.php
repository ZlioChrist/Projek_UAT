<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogMediaStorage
{
    private const ALLOWED_PREFIXES = [
        'cafes/',
        'imports/public/',
        'information/',
        'menu-items/',
        'payment-qrs/',
        'profile-photos/',
        'roasteries/',
        'uat-demo/',
    ];

    private const EXCLUDED_SEGMENTS = [
        'order-proofs',
    ];

    private const IMAGE_EXTENSIONS = [
        'avif',
        'gif',
        'jpeg',
        'jpg',
        'png',
        'svg',
        'webp',
    ];

    public function diskName(): string
    {
        return (string) config('filesystems.catalog_media_disk', 'public');
    }

    public static function cloudinaryPath(string $path): string
    {
        $path = ltrim(str_replace('\\', '/', trim($path)), '/');
        $extension = pathinfo($path, PATHINFO_EXTENSION);

        if (! in_array(strtolower($extension), self::IMAGE_EXTENSIONS, true)) {
            return $path;
        }

        return substr($path, 0, -(strlen($extension) + 1)).'__'.$extension;
    }

    public function url(?string $path): ?string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        return Storage::disk($this->diskName())->url(ltrim($path, '/'));
    }

    public function exists(?string $path): bool
    {
        $path = trim((string) $path);

        if ($path === '') {
            return false;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return true;
        }

        return Storage::disk($this->diskName())->exists(ltrim($path, '/'));
    }

    public function isSyncablePublicImage(string $path): bool
    {
        $path = ltrim(str_replace('\\', '/', trim($path)), '/');
        $lowerPath = strtolower($path);

        if (! Str::startsWith($lowerPath, self::ALLOWED_PREFIXES)) {
            return false;
        }

        foreach (explode('/', $lowerPath) as $segment) {
            if (in_array($segment, self::EXCLUDED_SEGMENTS, true)) {
                return false;
            }
        }

        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::IMAGE_EXTENSIONS, true);
    }
}
