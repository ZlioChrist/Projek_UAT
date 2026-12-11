<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Flysystem\UnableToWriteFile;
use RuntimeException;

class GoogleProfilePhotoService
{
    private const MAX_IMAGE_BYTES = 5242880;

    public function store(string $avatarUrl, int $userId): ?string
    {
        if (! $this->isSupportedGoogleAvatarUrl($avatarUrl)) {
            Log::warning('Google profile photo URL was rejected.', ['user_id' => $userId]);

            return null;
        }

        try {
            $response = Http::accept('image/jpeg,image/png,image/webp')
                ->timeout(8)
                ->withOptions(['allow_redirects' => false])
                ->get($avatarUrl);
        } catch (ConnectionException $exception) {
            Log::warning('Google profile photo download failed.', [
                'user_id' => $userId,
                'exception' => $exception::class,
            ]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Google profile photo request returned an unsuccessful status.', [
                'user_id' => $userId,
                'status' => $response->status(),
            ]);

            return null;
        }

        $imageBytes = $response->body();
        if ($imageBytes === '' || strlen($imageBytes) > self::MAX_IMAGE_BYTES) {
            Log::warning('Google profile photo was empty or exceeded the size limit.', ['user_id' => $userId]);

            return null;
        }

        $imageInfo = getimagesizefromstring($imageBytes);
        if (
            ! is_array($imageInfo)
            || ! in_array($imageInfo['mime'] ?? null, ['image/jpeg', 'image/png', 'image/webp'], true)
            || ($imageInfo[0] ?? 0) < 1
            || ($imageInfo[1] ?? 0) < 1
            || ($imageInfo[0] ?? 0) > 4096
            || ($imageInfo[1] ?? 0) > 4096
        ) {
            Log::warning('Google profile photo had an unsupported image format or dimensions.', ['user_id' => $userId]);

            return null;
        }

        $extension = match ($imageInfo['mime']) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        };
        $path = 'profile-photos/'.$userId.'/google-'.Str::uuid().'.'.$extension;
        try {
            $stored = Storage::disk(app(CatalogMediaStorage::class)->diskName())->put($path, $imageBytes);
        } catch (UnableToWriteFile|RuntimeException $exception) {
            Log::warning('Google profile photo could not be saved to media storage.', [
                'user_id' => $userId,
                'exception' => $exception::class,
            ]);

            return null;
        }

        if (! $stored) {
            Log::warning('Google profile photo could not be saved to media storage.', ['user_id' => $userId]);

            return null;
        }

        return $path;
    }

    public function isSupportedGoogleAvatarUrl(string $avatarUrl): bool
    {
        $parts = parse_url($avatarUrl);
        if (! is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https' || ! isset($parts['host'])) {
            return false;
        }

        $host = strtolower($parts['host']);

        return ! isset($parts['user'])
            && ! isset($parts['pass'])
            && ! isset($parts['port'])
            && ($host === 'googleusercontent.com' || str_ends_with($host, '.googleusercontent.com'));
    }
}
