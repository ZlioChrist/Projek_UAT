<?php

namespace App\Console\Commands;

use App\Services\CatalogMediaStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SyncCatalogMediaToCloudinary extends Command
{
    protected $signature = 'storage:sync-catalog-media-to-cloudinary {--dry-run : Show eligible public images without uploading them} {--additional-media-only : Sync only profile photos, payment QR codes, and demo images}';

    protected $description = 'Upload public catalog, news, profile, payment QR, and demo images to Cloudinary';

    public function handle(): int
    {
        $catalogStorage = app(CatalogMediaStorage::class);
        $files = array_values(array_filter(
            File::allFiles(storage_path('app/public')),
            function ($file) use ($catalogStorage): bool {
                $path = str_replace(DIRECTORY_SEPARATOR, '/', $file->getRelativePathname());
                if (! $catalogStorage->isSyncablePublicImage($path)) {
                    return false;
                }

                if (! $this->option('additional-media-only')) {
                    return true;
                }

                foreach (['cafes/payment-qr/', 'payment-qrs/', 'profile-photos/', 'uat-demo/'] as $prefix) {
                    if (str_starts_with($path, $prefix)) {
                        return true;
                    }
                }

                return false;
            },
        ));

        if ($files === []) {
            $this->info('No eligible public images found to upload.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info(sprintf('Would upload %d public images (%s).', count($files), $this->formatBytes(
                array_sum(array_map(fn ($file) => $file->getSize(), $files))
            )));

            return self::SUCCESS;
        }

        if ($catalogStorage->diskName() !== 'cloudinary') {
            $this->error('Set CATALOG_MEDIA_DISK=cloudinary before uploading public images.');

            return self::FAILURE;
        }

        $disk = Storage::disk($catalogStorage->diskName());
        $progress = $this->output->createProgressBar(count($files));
        $progress->start();

        foreach ($files as $file) {
            $path = str_replace(DIRECTORY_SEPARATOR, '/', $file->getRelativePathname());
            $stream = fopen($file->getPathname(), 'rb');

            if (! is_resource($stream)) {
                throw new RuntimeException("Unable to read public media file: {$path}");
            }

            try {
                if (! $disk->put($path, $stream)) {
                    throw new RuntimeException("Unable to upload public catalog image: {$path}");
                }
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            $progress->advance();
        }

        $progress->finish();
        $this->newLine();
        $this->info(sprintf('Uploaded %d public images.', count($files)));

        return self::SUCCESS;
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $size = (float) $bytes;

        foreach ($units as $unit) {
            if ($size < 1024 || $unit === 'GB') {
                return number_format($size, 1).' '.$unit;
            }

            $size /= 1024;
        }

        return number_format($size, 1).' GB';
    }
}
