<?php

namespace Tests\Unit;

use App\Services\GoogleProfilePhotoService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GoogleProfilePhotoServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['filesystems.catalog_media_disk' => 'public']);
    }

    public function test_it_downloads_and_stores_a_valid_google_avatar_in_its_original_image_format(): void
    {
        Storage::fake('public');
        $imageBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC');
        Http::fake([
            'https://lh3.googleusercontent.com/*' => Http::response($imageBytes, 200, [
                'Content-Type' => 'image/png',
            ]),
        ]);

        $path = app(GoogleProfilePhotoService::class)->store(
            'https://lh3.googleusercontent.com/a/test-avatar',
            42,
        );

        $this->assertNotNull($path);
        $this->assertStringStartsWith('profile-photos/42/google-', $path);
        $this->assertStringEndsWith('.png', $path);
        Storage::disk('public')->assertExists($path);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://lh3.googleusercontent.com/a/test-avatar');
    }

    public function test_it_rejects_avatar_urls_outside_googleusercontent(): void
    {
        Storage::fake('public');
        Http::fake();

        $path = app(GoogleProfilePhotoService::class)->store('http://127.0.0.1/avatar.png', 42);

        $this->assertNull($path);
        Http::assertNothingSent();
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
