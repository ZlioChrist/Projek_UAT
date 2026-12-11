<?php

namespace App\Storage;

use App\Services\CatalogMediaStorage;
use CodebarAg\FlysystemCloudinary\FlysystemCloudinaryAdapter;
use League\Flysystem\Config;
use RuntimeException;

class CloudinaryVerifiedAdapter extends FlysystemCloudinaryAdapter
{
    protected function upload(string $path, $body, Config $config): array|false
    {
        return parent::upload(CatalogMediaStorage::cloudinaryPath($path), $body, $config);
    }

    public function getUrl(string|array $path): string|false
    {
        if (is_array($path)) {
            $path['path'] = CatalogMediaStorage::cloudinaryPath($path['path']);
        } else {
            $path = CatalogMediaStorage::cloudinaryPath($path);
        }

        return parent::getUrl($path);
    }

    public function fileExists(string $path): bool
    {
        return parent::fileExists(CatalogMediaStorage::cloudinaryPath($path));
    }

    public function write(string $path, string $contents, Config $config): void
    {
        parent::write($path, $contents, $config);

        if ($this->meta === false) {
            throw new RuntimeException("Cloudinary failed to upload catalog media: {$path}");
        }
    }

    public function writeStream(string $path, $resource, Config $config): void
    {
        parent::writeStream($path, $resource, $config);

        if ($this->meta === false) {
            throw new RuntimeException("Cloudinary failed to upload catalog media: {$path}");
        }
    }

    public function update($path, $contents, Config $config): array|false
    {
        $metadata = parent::update($path, $contents, $config);

        if ($metadata === false) {
            throw new RuntimeException("Cloudinary failed to update catalog media: {$path}");
        }

        return $metadata;
    }

    public function updateStream($path, $resource, Config $config): array|false
    {
        $metadata = parent::updateStream($path, $resource, $config);

        if ($metadata === false) {
            throw new RuntimeException("Cloudinary failed to update catalog media: {$path}");
        }

        return $metadata;
    }

    public function delete(string $path): void
    {
        parent::delete(CatalogMediaStorage::cloudinaryPath($path));

        if (! $this->deleted) {
            throw new RuntimeException("Cloudinary failed to delete catalog media: {$path}");
        }
    }
}
