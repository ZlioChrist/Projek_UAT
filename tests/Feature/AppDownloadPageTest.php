<?php

namespace Tests\Feature;

use Tests\TestCase;

class AppDownloadPageTest extends TestCase
{
    public function test_download_page_supports_android_apk_and_ios_home_screen_install(): void
    {
        $apkPath = public_path('downloads/wadahngopi.apk');
        $this->assertFileExists($apkPath);

        $this->get(route('app.download'))
            ->assertOk()
            ->assertSee('Temukan tempat ngopi')
            ->assertSee('/downloads/wadahngopi.apk?v=' . filemtime($apkPath), false)
            ->assertSee('Cara memasang')
            ->assertSee('Tambahkan ke Layar Utama')
            ->assertSee('bukan aplikasi native App Store')
            ->assertSee('<meta name="apple-mobile-web-app-capable" content="yes">', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('app.download'))
            ->assertSee('UNDUH APLIKASI')
            ->assertSee('iPhone: pasang dari Safari');

    }

    public function test_native_app_does_not_show_or_open_the_app_download_page(): void
    {
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 WadahNgopiApp/1.0 (iOS)'])
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('UNDUH APLIKASI')
            ->assertDontSee('iPhone: pasang dari Safari');

        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 WadahNgopiApp/1.0 (iOS)'])
            ->get(route('app.download'))
            ->assertRedirect(route('home'));
    }
}
