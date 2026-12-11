<?php

namespace App\Console\Commands;

use App\Services\CatalogMediaStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SyncCatalogMediaToCloudinary extends Command
{
    protected $signature = 'storage:sync-catalog-media-to-cloudinary {--dry-run : Show eligible public catalog images without uploading them}';

    protected $description = 'Upload public cafe, roastery, and menu images to the catalog media disk';

    public function handle(): int
    {
        $catalogStorage = app(CatalogMediaStorage::class);
        $files = array_values(array_filter(
            File::allFiles(storage_path('app/public')),
            fn ($file) => $catalogStorage->isSyncableCatalogImage(
                str_replace(DIRECTORY_SEPARATOR, '/', $file->getRelativePathname())
            ),
        ));

        if ($files === []) {
            $this->info('No eligible public catalog images found to upload.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info(sprintf('Would upload %d catalog images (%s).', count($files), $this->formatBytes(
                array_sum(array_map(fn ($file) => $file->getSize(), $files))
            )));

            return self::SUCCESS;
        }

        if ($catalogStorage->diskName() !== 'cloudinary') {
            $this->error('Set CATALOG_MEDIA_DISK=cloudinary before uploading catalog images.');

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
        $this->info(sprintf('Uploaded %d public catalog images.', count($files)));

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
