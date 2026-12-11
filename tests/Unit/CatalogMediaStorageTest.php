<?php

namespace Tests\Unit;

use App\Services\CatalogMediaStorage;
use App\Storage\CloudinaryVerifiedAdapter;
use Cloudinary\Cloudinary;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogMediaStorageTest extends TestCase
{
    public function test_catalog_urls_use_the_configured_media_disk_and_keep_external_urls(): void
    {
        config(['filesystems.catalog_media_disk' => 'cloudinary']);
        Storage::fake('cloudinary');

        $storage = app(CatalogMediaStorage::class);
        $expectedUrl = Storage::disk('cloudinary')->url('cafes/gallery/cafe.webp');

        $this->assertSame($expectedUrl, $storage->url('cafes/gallery/cafe.webp'));
        $this->assertSame('https://images.example/cafe.webp', $storage->url('https://images.example/cafe.webp'));
    }

    public function test_cloudinary_paths_preserve_extensions_without_double_extension_urls(): void
    {
        $adapter = new CloudinaryVerifiedAdapter(new Cloudinary([
            'cloud' => ['cloud_name' => 'demo'],
        ]));

        $url = $adapter->getUrl('cafes/gallery/cafe.jpg');

        $this->assertStringContainsString('cafes/gallery/cafe__jpg', $url);
        $this->assertStringNotContainsString('cafe.jpg.jpg', $url);
        $this->assertSame('cafes/gallery/cafe__png', CatalogMediaStorage::cloudinaryPath('cafes/gallery/cafe.png'));
        $this->assertSame('cafes/gallery/cafe__JPG', CatalogMediaStorage::cloudinaryPath('cafes/gallery/cafe.JPG'));
    }

    public function test_configured_cloudinary_disk_generates_catalog_urls(): void
    {
        config([
            'filesystems.disks.cloudinary.cloud_name' => 'demo',
            'filesystems.disks.cloudinary.api_key' => 'test',
            'filesystems.disks.cloudinary.api_secret' => 'test',
        ]);
        Storage::forgetDisk('cloudinary');

        $url = Storage::disk('cloudinary')->url('cafes/gallery/cafe.jpg');

        $this->assertStringContainsString('res.cloudinary.com/demo/image/upload', $url);
        $this->assertStringContainsString('cafes/gallery/cafe__jpg', $url);
        $this->assertStringNotContainsString('cafe.jpg.jpg', $url);
    }

    public function test_cloudinary_sync_only_includes_public_catalog_images(): void
    {
        $storage = app(CatalogMediaStorage::class);

        $this->assertTrue($storage->isSyncableCatalogImage('cafes/gallery/cafe.webp'));
        $this->assertTrue($storage->isSyncableCatalogImage('imports/public/menu.jpg'));
        $this->assertFalse($storage->isSyncableCatalogImage('profile-photos/12/avatar.jpg'));
        $this->assertFalse($storage->isSyncableCatalogImage('cafes/payment-qr/shop.png'));
        $this->assertFalse($storage->isSyncableCatalogImage('uat-demo/qris.svg'));
        $this->assertFalse($storage->isSyncableCatalogImage('information/banner.jpg'));
    }
}
