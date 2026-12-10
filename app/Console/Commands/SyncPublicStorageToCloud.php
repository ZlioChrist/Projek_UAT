<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SyncPublicStorageToCloud extends Command
{
    protected $signature = 'storage:sync-public-to-cloud {--dry-run : Show the number of files without uploading them}';

    protected $description = 'Upload existing public media files to the configured public filesystem';

    public function handle(): int
    {
        $files = File::allFiles(storage_path('app/public'));

        if ($files === []) {
            $this->info('No public files found to upload.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info(sprintf('Would upload %d files (%s).', count($files), $this->formatBytes(
                array_sum(array_map(fn ($file) => $file->getSize(), $files))
            )));

            return self::SUCCESS;
        }

        $disk = Storage::disk('public');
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
                    throw new RuntimeException("Unable to upload public media file: {$path}");
                }
            } finally {
                fclose($stream);
            }

            $progress->advance();
        }

        $progress->finish();
        $this->newLine();
        $this->info(sprintf('Uploaded %d public files.', count($files)));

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
