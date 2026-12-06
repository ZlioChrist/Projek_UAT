<?php

namespace Tests\Feature;

use Tests\TestCase;

class AppDownloadPageTest extends TestCase
{
    public function test_android_app_download_page_links_to_the_release_apk(): void
    {
        $apkPath = public_path('downloads/wadahngopi.apk');
        $this->assertFileExists($apkPath);

        $this->get(route('app.download'))
            ->assertOk()
            ->assertSee('Temukan tempat ngopi favoritmu')
            ->assertSee('/downloads/wadahngopi.apk?v=' . filemtime($apkPath), false)
            ->assertSee('Cara memasang');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('app.download'))
            ->assertSee('APLIKASI ANDROID');

    }
}
