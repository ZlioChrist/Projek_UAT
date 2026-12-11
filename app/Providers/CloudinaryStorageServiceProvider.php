<?php

namespace App\Providers;

use App\Storage\CloudinaryVerifiedAdapter;
use Cloudinary\Cloudinary;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem;

class CloudinaryStorageServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Storage::extend('cloudinary_verified', function (Application $app, array $config): FilesystemAdapter {
            $adapter = new CloudinaryVerifiedAdapter(new Cloudinary($config));

            return new FilesystemAdapter(new Filesystem($adapter, $config), $adapter, $config);
        });
    }
}
