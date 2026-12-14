<?php

namespace Tests\Unit;

use App\Services\CatalogMediaStorage;
use App\Storage\CloudinaryVerifiedAdapter;
use Cloudinary\Cloudinary;
use App\Models\Cafe;
use App\Models\Information;
use App\Models\Roastery;
use App\Models\User;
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
        $this->assertSame('uat-demo/sample__svg', CatalogMediaStorage::cloudinaryPath('uat-demo/sample.svg'));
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

    public function test_profile_and_payment_qr_urls_use_the_configured_media_disk(): void
    {
        config([
            'filesystems.catalog_media_disk' => 'cloudinary',
            'filesystems.disks.cloudinary.cloud_name' => 'demo',
            'filesystems.disks.cloudinary.api_key' => 'test',
            'filesystems.disks.cloudinary.api_secret' => 'test',
        ]);
        Storage::forgetDisk('cloudinary');

        $user = new User;
        $user->profile_photo_path = 'profile-photos/12/avatar.jpg';
        $cafe = new Cafe;
        $cafe->payment_qr_path = 'cafes/payment-qr/qr.jpg';
        $roastery = new Roastery;
        $roastery->payment_qr_path = 'payment-qrs/qr.png';

        $this->assertStringContainsString('profile-photos/12/avatar__jpg', $user->profile_photo_url);
        $this->assertStringContainsString('cafes/payment-qr/qr__jpg', $cafe->payment_qr_url);
        $this->assertStringContainsString('payment-qrs/qr__png', $roastery->payment_qr_url);
    }

    public function test_information_image_urls_use_the_configured_media_disk(): void
    {
        config(['filesystems.catalog_media_disk' => 'cloudinary']);
        Storage::fake('cloudinary');

        $information = new Information;
        $information->image_path = 'information/cover.jpg';

        $this->assertSame(
            Storage::disk('cloudinary')->url('information/cover.jpg'),
            $information->image_url,
        );
    }

    public function test_sync_includes_public_profiles_qrs_and_demo_images_but_excludes_order_proofs(): void
    {
        $storage = app(CatalogMediaStorage::class);

        $this->assertTrue($storage->isSyncablePublicImage('cafes/gallery/cafe.webp'));
        $this->assertTrue($storage->isSyncablePublicImage('imports/public/menu.jpg'));
        $this->assertTrue($storage->isSyncablePublicImage('information/cover.jpg'));
        $this->assertTrue($storage->isSyncablePublicImage('information/content-images/inline.png'));
        $this->assertTrue($storage->isSyncablePublicImage('profile-photos/12/avatar.jpg'));
        $this->assertTrue($storage->isSyncablePublicImage('cafes/payment-qr/shop.png'));
        $this->assertTrue($storage->isSyncablePublicImage('payment-qrs/shop.jpeg'));
        $this->assertTrue($storage->isSyncablePublicImage('uat-demo/qris-bukan-pembayaran.svg'));
        $this->assertFalse($storage->isSyncablePublicImage('order-proofs/12/receipt.jpg'));
        $this->assertFalse($storage->isSyncablePublicImage('payment-proofs/12/receipt.jpg'));
    }
}
