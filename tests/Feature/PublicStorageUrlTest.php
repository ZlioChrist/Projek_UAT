<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicStorageUrlTest extends TestCase
{
    public function test_public_storage_urls_are_relative_to_the_current_host(): void
    {
        $this->assertSame(
            '/storage/profile-photos/34/avatar.jpg',
            Storage::disk('public')->url('profile-photos/34/avatar.jpg'),
        );
    }
}
