<?php

use App\Livewire\CafeMap;
use App\Models\Cafe;
use App\Models\Facility;
use App\Models\User;
use App\Services\CafeAddressService;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

it('shows only published cafes with coordinates and filters them from voice criteria', function () {
    $matchingCafe = Cafe::factory()->create([
        'name' => 'Kedai Wi-Fi',
        'status' => 'published',
        'has_wifi' => true,
        'latitude' => -0.5,
        'longitude' => 117.1,
    ]);
    $nonMatchingCafe = Cafe::factory()->create([
        'name' => 'Kedai Tanpa Wi-Fi',
        'status' => 'published',
        'has_wifi' => false,
        'latitude' => -0.6,
        'longitude' => 117.2,
    ]);
    Cafe::factory()->create([
        'name' => 'Kafe Tanpa Koordinat',
        'status' => 'published',
        'latitude' => null,
        'longitude' => null,
    ]);
    Cafe::factory()->create([
        'name' => 'Kafe Koordinat Tidak Valid',
        'status' => 'published',
        'latitude' => 95,
        'longitude' => 117.3,
    ]);
    Cafe::factory()->create([
        'name' => 'Kafe Draft',
        'status' => 'draft',
        'latitude' => -0.7,
        'longitude' => 117.3,
    ]);

    Livewire::test(CafeMap::class)
        ->assertSeeText($matchingCafe->name)
        ->assertSeeText($nonMatchingCafe->name)
        ->assertDontSeeText('Data dan panduan QGIS')
        ->assertDontSeeText('Kafe Tanpa Koordinat')
        ->assertDontSeeText('Kafe Koordinat Tidak Valid')
        ->assertDontSeeText('Kafe Draft')
        ->set('voiceCommand', 'cari kafe dengan wifi')
        ->call('applyVoiceCommand')
        ->assertSet('activeFeatureKeys', ['wifi'])
        ->assertSeeText($matchingCafe->name)
        ->assertDontSeeText($nonMatchingCafe->name);
});

it('shows QGIS nearest-road data only to developers', function () {
    Cafe::factory()->create([
        'name' => 'Kafe dengan Analisis QGIS',
        'status' => 'published',
        'latitude' => -0.5,
        'longitude' => 117.1,
        'qgis_nearest_road_name' => 'Jalan Arif Rahman Hakim',
        'qgis_nearest_road_distance_meters' => 7.5,
    ]);

    Livewire::test(CafeMap::class)
        ->assertDontSeeText('Jalan terdekat (QGIS): Jalan Arif Rahman Hakim')
        ->assertDontSeeText('7,5 m');

    $this->actingAs(User::factory()->create(['role' => 'developer']));

    Livewire::test(CafeMap::class)
        ->assertSeeText('Jalan terdekat (QGIS): Jalan Arif Rahman Hakim')
        ->assertSeeText('7,5 m');
});

it('matches a requested facility recorded for a cafe', function () {
    $cafe = Cafe::factory()->create([
        'name' => 'Kafe Berparkir',
        'status' => 'published',
    ]);
    Facility::query()->create([
        'cafe_id' => $cafe->id,
        'name' => 'Parkir luas',
    ]);

    Livewire::test(CafeMap::class)
        ->set('voiceCommand', 'cari kafe dengan parkir')
        ->call('applyVoiceCommand')
        ->assertSet('activeFeatureKeys', ['parking'])
        ->assertSeeText($cafe->name);
});

it('filters and analyzes a published cafe by its recorded name', function () {
    $targetCafe = Cafe::factory()->create([
        'name' => 'Kopi Komak',
        'status' => 'published',
        'latitude' => -0.5,
        'longitude' => 117.1,
        'address' => 'Jl. Juanda No. 10, Samarinda',
    ]);
    Cafe::factory()->create([
        'name' => 'Kopi Lain',
        'status' => 'published',
        'latitude' => -0.6,
        'longitude' => 117.2,
    ]);

    Livewire::test(CafeMap::class)
        ->set('voiceCommand', 'Cari Kopi Komak')
        ->call('applyVoiceCommand')
        ->assertSet('activeCafeName', 'Kopi Komak')
        ->assertSeeText('Kafe: Kopi Komak')
        ->assertSeeText($targetCafe->name)
        ->assertDontSeeText('Kopi Lain')
        ->assertDontSeeText('kafe dianalisis')
        ->call('analyzeMapData')
        ->assertSeeText('1 kafe dianalisis');
});

it('analyzes only mapped cafes that match the requested facilities', function () {
    $completeMatch = Cafe::factory()->create([
        'name' => 'Kafe Wi-Fi dan Parkir',
        'status' => 'published',
        'has_wifi' => true,
        'address' => 'Jl. Juanda 2 No. 10, Samarinda',
        'latitude' => -0.5,
        'longitude' => 117.1,
    ]);
    Facility::query()->create([
        'cafe_id' => $completeMatch->id,
        'name' => 'Parkir luas',
    ]);
    Cafe::factory()->create([
        'name' => 'Kafe Wi-Fi Saja',
        'status' => 'published',
        'has_wifi' => true,
        'address' => 'Jl. Antasari No. 8, Samarinda',
        'latitude' => -0.51,
        'longitude' => 117.11,
    ]);
    Cafe::factory()->create([
        'name' => 'Kafe Tanpa Fasilitas',
        'status' => 'published',
        'has_wifi' => false,
        'address' => 'Jl. Bung Tomo No. 4, Samarinda',
        'latitude' => -0.52,
        'longitude' => 117.12,
    ]);

    Livewire::test(CafeMap::class)
        ->set('voiceCommand', 'kafe dengan Wi-Fi dan parkir')
        ->call('applyVoiceCommand')
        ->assertDontSeeText('Temuan dari data')
        ->call('analyzeMapData')
        ->assertSeeText('Lingkup: 2 kafe pada peta')
        ->assertSeeText('Temuan dari data')
        ->assertSeeText('Wi-Fi')
        ->assertSeeText('Parkir luas')
        ->assertSeeText('Jalan Juanda 2')
        ->assertSeeText('Jalan Antasari')
        ->assertDontSeeText('Kafe Tanpa Fasilitas')
        ->assertDontSeeText('Jalan Bung Tomo');
});

it('clears stale filters when a new text command cannot be analyzed', function () {
    Livewire::test(CafeMap::class)
        ->set('voiceCommand', 'kafe dengan Wi-Fi')
        ->call('applyVoiceCommand')
        ->assertSet('activeFeatureKeys', ['wifi'])
        ->set('voiceCommand', 'kafe dengan teleportasi')
        ->call('applyVoiceCommand')
        ->assertSet('activeFeatureKeys', [])
        ->assertSet('activeStreet', null)
        ->assertSeeText('Kriteria belum dikenali')
        ->assertDontSeeText('Temuan dari data')
        ->call('analyzeMapData')
        ->assertSeeText('Temuan dari data');
});

it('filters by an exact normalized street name without combining similarly named roads', function () {
    $juandaTwo = Cafe::factory()->create([
        'name' => 'Kafe Juanda Dua',
        'status' => 'published',
        'address' => 'Jl. Juanda 2 No. 10, Samarinda',
        'latitude' => -0.5,
        'longitude' => 117.1,
    ]);
    Cafe::factory()->create([
        'name' => 'Kafe Juanda Tiga',
        'status' => 'published',
        'address' => 'Jalan Juanda 3 No. 10, Samarinda',
        'latitude' => -0.6,
        'longitude' => 117.2,
    ]);

    $component = Livewire::test(CafeMap::class)
        ->call('filterByStreet', 'Jalan Juanda 2')
        ->assertSet('activeStreet', 'Jalan Juanda 2')
        ->assertSeeText('1 kafe pada peta')
        ->assertSeeText('dari 2 kafe publik');

    expect(app(CafeAddressService::class)->streetFromAddress($juandaTwo->address))
        ->toBe('Jalan Juanda 2');
});

it('applies suggested voice searches using the same filter behavior as typed commands', function () {
    $cafe = Cafe::factory()->create([
        'name' => 'Kafe Wi-Fi Pilihan',
        'status' => 'published',
        'has_wifi' => true,
        'latitude' => -0.5,
        'longitude' => 117.1,
    ]);

    Livewire::test(CafeMap::class)
        ->call('applySuggestedCommand', 'kafe dengan Wi-Fi')
        ->assertSet('activeFeatureKeys', ['wifi'])
        ->assertSeeText($cafe->name);
});

it('resolves requested facilities beyond the first one hundred options', function () {
    foreach (range(0, 99) as $index) {
        Facility::query()->create([
            'name' => sprintf('Facility %03d', $index),
        ]);
    }

    $cafe = Cafe::factory()->create([
        'name' => 'Kafe Fasilitas Lengkap',
        'status' => 'published',
    ]);
    Facility::query()->create([
        'cafe_id' => $cafe->id,
        'name' => 'ZZZ Fasilitas Khusus',
    ]);

    Livewire::test(CafeMap::class)
        ->set('voiceCommand', 'cari kafe dengan ZZZ Fasilitas Khusus')
        ->call('applyVoiceCommand')
        ->assertSet('activeFeatureKeys', ['custom_'.sha1('zzz fasilitas khusus')])
        ->assertSeeText($cafe->name);
});

it('displays a road route returned by the routing service', function () {
    $cafe = Cafe::factory()->create([
        'name' => 'Tujuan Rute',
        'status' => 'published',
        'latitude' => -0.51,
        'longitude' => 117.11,
    ]);

    Http::fake([
        'router.project-osrm.org/route/v1/driving/*' => Http::response([
            'code' => 'Ok',
            'routes' => [[
                'distance' => 1250,
                'duration' => 420,
                'geometry' => [
                    'type' => 'LineString',
                    'coordinates' => [[117.1, -0.5], [117.11, -0.51]],
                ],
            ]],
        ]),
    ]);

    Livewire::test(CafeMap::class)
        ->call('setUserLocation', -0.5, 117.1)
        ->call('calculateRoute', $cafe->id)
        ->assertSet('routeError', null)
        ->assertSeeText('Rute berkendara ke Tujuan Rute')
        ->assertSeeText('Estimasi tidak memakai lalu lintas waktu nyata')
        ->assertDispatched('cafe-map-route-updated');
});

it('reports a routing service failure without drawing a route', function () {
    $cafe = Cafe::factory()->create([
        'status' => 'published',
        'latitude' => -0.51,
        'longitude' => 117.11,
    ]);

    Http::fake([
        'router.project-osrm.org/route/v1/driving/*' => Http::response([], 503),
    ]);

    Livewire::test(CafeMap::class)
        ->call('setUserLocation', -0.5, 117.1)
        ->call('calculateRoute', $cafe->id)
        ->assertSet('routeError', 'Layanan rute jalan tidak dapat dihubungi. Coba lagi nanti.')
        ->assertNotDispatched('cafe-map-route-updated');
});
