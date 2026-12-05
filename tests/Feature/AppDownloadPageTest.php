<?php

namespace Tests\Feature;

use Tests\TestCase;

class AppDownloadPageTest extends TestCase
{
    public function test_android_app_download_page_links_to_the_release_apk(): void
    {
        $this->get(route('app.download'))
            ->assertOk()
            ->assertSee('Temukan tempat ngopi favoritmu')
            ->assertSee('/downloads/wadahngopi.apk', false)
            ->assertSee('Cara memasang');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('app.download'))
            ->assertSee('APLIKASI ANDROID');

        $this->assertFileExists(public_path('downloads/wadahngopi.apk'));
    }
}
