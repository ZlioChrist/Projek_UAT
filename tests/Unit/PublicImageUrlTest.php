<?php

namespace Tests\Unit;

use App\Models\Cafe;
use App\Models\Roastery;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicImageUrlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['filesystems.disks.public.url' => 'https://images.example.test']);
        Storage::forgetDisk('public');
    }

    public function test_it_uses_the_configured_public_filesystem_url_for_cafe_and_roastery_images(): void
    {
        $cafe = new Cafe([
            'image_path' => 'cafes/photo.jpg',
            'images' => [],
        ]);
        $roastery = new Roastery([
            'image_path' => 'roasteries/main.jpg',
            'images' => [],
        ]);

        $this->assertSame('https://images.example.test/cafes/photo.jpg', $cafe->processed_images[0]);
        $this->assertSame('https://images.example.test/roasteries/main.jpg', $roastery->processed_images[0]);
    }
}
