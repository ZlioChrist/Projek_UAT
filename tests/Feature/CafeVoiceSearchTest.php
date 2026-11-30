<?php

use App\Livewire\CafeRoulette;
use App\Models\Cafe;
use App\Models\Facility;
use App\Models\MenuItem;
use App\Services\CafeVoiceSearchService;
use App\Services\OpenStreetMapGeocodingService;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    config([
        'services.gemini.api_key' => null,
    ]);
});

it('detects requested facilities without treating negated facilities as requirements', function () {
    $cafe = Cafe::factory()->create();
    Facility::query()->create(['cafe_id' => $cafe->id, 'name' => 'Mushola']);

    $service = app(CafeVoiceSearchService::class);
    $features = $service->requestedFeatures('Cari kafe dengan Wi-Fi dan mushola, tidak perlu parkir');
    $conversationalFeatures = $service->requestedFeatures('Halo saya mau cari kafe yang ada wifinya dan buka 24 jam');
    $negatedFeatures = $service->requestedFeatures('Cari kafe yang tidak ada Wi-Fi-nya dan buka 24 jam');
    $cozyFeatures = $service->requestedFeatures('Saya mau tau rekomendasi kafe yang cozy dan nyaman serta buka 24 jam');
    $paraphrasedFeatures = $service->requestedFeatures('Boleh carikan tempat ngopi yang suasananya santai dan buka nonstop?');

    expect(collect($features)->pluck('key')->all())->toBe(['wifi', 'mushola'])
        ->and(collect($conversationalFeatures)->pluck('key')->all())->toBe(['wifi', 'open_24_hours'])
        ->and(collect($negatedFeatures)->pluck('key')->all())->toBe(['open_24_hours'])
        ->and(collect($cozyFeatures)->pluck('key')->all())->toBe(['cozy', 'open_24_hours'])
        ->and(collect($paraphrasedFeatures)->pluck('key')->all())->toBe(['cozy', 'open_24_hours']);
});

it('returns a general cafe recommendation when no specific criteria are given', function () {
    $cafe = Cafe::factory()->create(['name' => 'Pilihan Umum']);

    $component = Livewire::test(CafeRoulette::class)
        ->set('voiceCommand', 'Boleh rekomendasi kafe dong?')
        ->call('searchNearbyByVoice');

    $groups = collect($component->get('voiceSearchGroups'))->keyBy('key');

    expect($component->get('voiceSearchError'))->toBeNull()
        ->and($groups['complete']['title'])->toBe('Rekomendasi kafe')
        ->and(collect($groups['complete']['cafes'])->pluck('name')->all())->toContain($cafe->name);
});

it('uses Gemini to interpret an unfamiliar customer request', function () {
    config([
        'services.gemini.api_key' => 'test-gemini-api-key',
    ]);
    Http::fake([
        'generativelanguage.googleapis.com/v1beta/models/*:generateContent' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => '{"intent":"recommendation","location_type":"none","location":null,"cafe_name":null,"features":[]}',
                    ]],
                ],
            ]],
        ]),
    ]);
    $cafe = Cafe::factory()->create(['name' => 'Rekomendasi dari Asisten']);

    $component = Livewire::test(CafeRoulette::class)
        ->set('voiceCommand', 'Tolong pilihin dong')
        ->call('searchNearbyByVoice');
    $groups = collect($component->get('voiceSearchGroups'))->keyBy('key');

    expect($component->get('voiceSearchError'))->toBeNull()
        ->and($groups['complete']['title'])->toBe('Rekomendasi kafe')
        ->and(collect($groups['complete']['cafes'])->pluck('name')->all())->toContain($cafe->name);

    Http::assertSent(fn ($request): bool => str_contains($request->url(), ':generateContent')
        && json_decode($request['contents'][0]['parts'][0]['text'], true)['question'] === 'Tolong pilihin dong');
});

it('searches published cafe addresses by street and tolerates a small speech transcription error', function () {
    Http::fake();
    $antasariCafe = Cafe::factory()->create([
        'name' => 'Titik Koma Antasari',
        'address' => 'Jl. P Antasari No.20 B, Samarinda',
    ]);
    $bungTomoCafe = Cafe::factory()->create([
        'name' => '212 Coffee Bung Tomo',
        'address' => 'Jl. Bung Tomo No.18c, Samarinda',
    ]);
    Cafe::factory()->create([
        'name' => 'Cafe Juanda',
        'address' => 'Jl. Juanda No.10, Samarinda',
    ]);

    $antasariSearch = Livewire::test(CafeRoulette::class)
        ->set('voiceCommand', 'Apakah ada kafe di Jalan Antasari Samarinda?')
        ->call('searchNearbyByVoice');
    $antasariGroups = collect($antasariSearch->get('voiceSearchGroups'))->keyBy('key');

    $bungTomoSearch = Livewire::test(CafeRoulette::class)
        ->set('voiceCommand', 'Saya mau cari kafe di Jalan Bung Tomong Samarinda')
        ->call('searchNearbyByVoice');
    $bungTomoGroups = collect($bungTomoSearch->get('voiceSearchGroups'))->keyBy('key');

    $multipleStreetsSearch = Livewire::test(CafeRoulette::class)
        ->set('voiceCommand', 'Ada kafe di Jalan Antasari atau Bung Tomo?')
        ->call('searchNearbyByVoice');
    $multipleStreetsGroups = collect($multipleStreetsSearch->get('voiceSearchGroups'))->keyBy('key');
    $multipleStreetCafeIds = collect($multipleStreetsGroups['complete']['cafes'])->pluck('id')->all();

    expect($antasariSearch->get('voiceSearchError'))->toBeNull()
        ->and(collect($antasariGroups['complete']['cafes'])->pluck('id')->all())->toContain($antasariCafe->id)
        ->and(collect($antasariGroups['complete']['cafes'])->pluck('id')->all())->not->toContain($bungTomoCafe->id)
        ->and($bungTomoSearch->get('voiceSearchError'))->toBeNull()
        ->and(collect($bungTomoGroups['complete']['cafes'])->pluck('id')->all())->toContain($bungTomoCafe->id)
        ->and(collect($bungTomoGroups['complete']['cafes'])->pluck('id')->all())->not->toContain($antasariCafe->id)
        ->and($bungTomoGroups['complete']['cafes'][0]['address'])->toContain('Bung Tomo')
        ->and($multipleStreetCafeIds)->toContain($antasariCafe->id)
        ->and($multipleStreetCafeIds)->toContain($bungTomoCafe->id)
        ->and($multipleStreetCafeIds)->not->toContain(Cafe::query()->where('name', 'Cafe Juanda')->value('id'));

    Http::assertNothingSent();
});

it('recommends cafes described as cozy that are open 24 hours', function () {
    $cozyCafe = Cafe::factory()->create([
        'name' => 'Kafe Cozy 24 Jam',
        'description' => 'Suasana cozy dan nyaman untuk bekerja atau bersantai.',
        'is_24_hours' => true,
    ]);
    $unmatchedCafe = Cafe::factory()->create([
        'name' => 'Kafe Biasa 24 Jam',
        'description' => 'Tempat makan sederhana.',
        'is_24_hours' => true,
    ]);

    $component = Livewire::test(CafeRoulette::class)
        ->set('voiceCommand', 'Saya mau tau rekomendasi kafe yang cozy dan nyaman serta buka 24 jam')
        ->set('maxMenuPrice', 0)
        ->call('searchNearbyByVoice');

    $groups = collect($component->get('voiceSearchGroups'))->keyBy('key');

    expect(collect($groups['complete']['cafes'])->pluck('name')->all())->toContain($cozyCafe->name)
        ->and(collect($groups['partial']['cafes'])->pluck('name')->all())->toContain($unmatchedCafe->name);
});

it('geocodes an Indonesian address with Nominatim and caches the result', function () {
    Http::fake([
        'nominatim.openstreetmap.org/search*' => Http::response([[
            'display_name' => 'Jalan Juanda, Samarinda, Kalimantan Timur, Indonesia',
            'lat' => '-0.47',
            'lon' => '117.15',
        ]]),
    ]);

    $service = app(OpenStreetMapGeocodingService::class);
    $location = $service->geocode('Jalan Juanda, Samarinda');
    $cachedLocation = $service->geocode(' jalan juanda, samarinda ');

    expect($location)->toBe([
        'latitude' => -0.47,
        'longitude' => 117.15,
        'formatted_address' => 'Jalan Juanda, Samarinda, Kalimantan Timur, Indonesia',
    ])->and($cachedLocation)->toBe($location);

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request->url() === 'https://nominatim.openstreetmap.org/search'
        && $request->hasHeader('User-Agent', 'WadahNgopi/1.0 ('.config('app.url').')')
        && $request['format'] === 'jsonv2'
        && $request['countrycodes'] === 'id');
});

it('reports when Nominatim cannot find the requested address', function () {
    Http::fake([
        'nominatim.openstreetmap.org/search*' => Http::response([]),
    ]);

    expect(fn () => app(OpenStreetMapGeocodingService::class)->geocode('alamat yang tidak ditemukan'))
        ->toThrow(RuntimeException::class, 'Alamat tidak ditemukan');
});

it('searches by a city-only location without requiring facility keywords', function () {
    Http::fake([
        'nominatim.openstreetmap.org/search*' => Http::response([[
            'display_name' => 'Samarinda, Kalimantan Timur, Indonesia',
            'lat' => '-0.47',
            'lon' => '117.15',
        ]]),
    ]);

    $cafe = Cafe::factory()->create([
        'name' => 'Cafe Samarinda',
        'latitude' => -0.47,
        'longitude' => 117.15,
        'has_wifi' => false,
    ]);

    $component = Livewire::test(CafeRoulette::class)
        ->set('voiceCommand', 'Samarinda')
        ->set('maxMenuPrice', 0)
        ->call('searchNearbyByVoice');

    $groups = collect($component->get('voiceSearchGroups'))->keyBy('key');

    expect($component->get('voiceSearchError'))->toBeNull()
        ->and($groups['complete']['title'])->toBe('Kafe di sekitar lokasi')
        ->and(collect($groups['complete']['cafes'])->pluck('name')->all())->toContain($cafe->name)
        ->and($groups['complete']['cafes'][0]['matched_facilities'])->toBe([])
        ->and($component->get('voiceSearchLocationLabel'))->toContain('Samarinda');
});

it('uses supplied GPS coordinates for a nearby-me request without geocoding the phrase', function () {
    Http::fake();

    $cafe = Cafe::factory()->create([
        'name' => 'Cafe Dekat Saya',
        'latitude' => -0.47,
        'longitude' => 117.15,
    ]);

    $component = Livewire::test(CafeRoulette::class)
        ->set('voiceCommand', 'Ada kafe yang dekat dengan lokasi saya saat ini nggak?')
        ->set('voiceLatitude', -0.47)
        ->set('voiceLongitude', 117.15)
        ->set('maxMenuPrice', 0)
        ->call('searchNearbyByVoice');
    $component->assertHasNoErrors();

    $groups = collect($component->get('voiceSearchGroups'))->keyBy('key');

    expect($component->get('voiceSearchError'))->toBeNull()
        ->and(collect($groups['complete']['cafes'])->pluck('name')->all())->toContain($cafe->name);

    Http::assertNothingSent();
});

it('answers a cafe address question by matching the cafe name', function () {
    $cafe = Cafe::factory()->create([
        'name' => '212 COFFEE & SPACE',
        'address' => 'Jl. Bung Tomo No.18c, Samarinda',
    ]);
    $titikKoma = Cafe::factory()->create([
        'name' => 'Titik Koma Antasari Samarinda',
        'address' => 'Jl. P Antasari No.20 B, Samarinda',
    ]);

    $component = Livewire::test(CafeRoulette::class)
        ->set('voiceCommand', '212 Coffee itu di jalan mana?')
        ->call('searchNearbyByVoice');

    $groups = collect($component->get('voiceSearchGroups'))->keyBy('key');
    $titikKomaComponent = Livewire::test(CafeRoulette::class)
        ->set('voiceCommand', 'Saya mau tau lokasi Titik Koma itu di jalan apa?')
        ->call('searchNearbyByVoice');
    $titikKomaGroups = collect($titikKomaComponent->get('voiceSearchGroups'))->keyBy('key');

    expect($component->get('voiceSearchError'))->toBeNull()
        ->and($groups['address']['count'])->toBe(1)
        ->and($groups['address']['cafes'][0]['name'])->toBe($cafe->name)
        ->and($groups['address']['cafes'][0]['address'])->toBe('Jl. Bung Tomo No.18c, Samarinda')
        ->and($component->get('voiceSearchSummary'))->toContain('Jl. Bung Tomo No.18c, Samarinda')
        ->and($titikKomaGroups['address']['cafes'][0]['name'])->toBe($titikKoma->name)
        ->and($titikKomaGroups['address']['cafes'][0]['address'])->toBe('Jl. P Antasari No.20 B, Samarinda');
});

it('groups nearby cafes by recorded facilities and filters menu prices', function () {
    $complete = Cafe::factory()->create([
        'name' => 'Cafe Lengkap',
        'latitude' => 0.01,
        'longitude' => 0,
        'has_wifi' => true,
    ]);
    $partial = Cafe::factory()->create([
        'name' => 'Cafe Sebagian',
        'latitude' => 0.02,
        'longitude' => 0,
        'has_wifi' => true,
    ]);
    $unrecorded = Cafe::factory()->create([
        'name' => 'Cafe Belum Tercatat',
        'latitude' => 0.005,
        'longitude' => 0,
        'has_wifi' => false,
    ]);
    $overBudget = Cafe::factory()->create([
        'name' => 'Cafe Di Atas Anggaran',
        'latitude' => 0.001,
        'longitude' => 0,
        'has_wifi' => true,
    ]);

    Facility::query()->create(['cafe_id' => $complete->id, 'name' => 'Mushola']);
    Facility::query()->create(['cafe_id' => $partial->id, 'name' => 'Parkir']);

    foreach ([$complete, $partial, $unrecorded] as $cafe) {
        MenuItem::query()->create([
            'cafe_id' => $cafe->id,
            'name' => 'Kopi',
            'price' => 4500,
            'stock' => 10,
            'is_active' => true,
        ]);
    }

    MenuItem::query()->create([
        'cafe_id' => $overBudget->id,
        'name' => 'Kopi',
        'price' => 6000,
        'stock' => 10,
        'is_active' => true,
    ]);

    $component = Livewire::test(CafeRoulette::class)
        ->set('voiceCommand', 'Cari kafe dengan Wi-Fi dan mushola harga maksimal Rp5.000')
        ->set('voiceLatitude', 0)
        ->set('voiceLongitude', 0)
        ->call('searchNearbyByVoice');

    $groups = collect($component->get('voiceSearchGroups'))->keyBy('key');

    expect(collect($groups['complete']['cafes'])->pluck('name')->all())->toContain('Cafe Lengkap')
        ->and(collect($groups['partial']['cafes'])->pluck('name')->all())->toContain('Cafe Sebagian')
        ->and(collect($groups['unrecorded']['cafes'])->pluck('name')->all())->toContain('Cafe Belum Tercatat')
        ->and(collect($groups)->pluck('cafes')->flatten(1)->pluck('name')->all())->not->toContain('Cafe Di Atas Anggaran');
});

it('searches matching cafes across all locations when no starting location is provided', function () {
    $cafe = Cafe::factory()->create([
        'name' => 'Cafe Tanpa Koordinat',
        'latitude' => null,
        'longitude' => null,
        'has_wifi' => true,
    ]);

    MenuItem::query()->create([
        'cafe_id' => $cafe->id,
        'name' => 'Kopi',
        'price' => 4500,
        'stock' => 10,
        'is_active' => true,
    ]);

    $component = Livewire::test(CafeRoulette::class)
        ->set('voiceCommand', 'Cari kafe dengan Wi-Fi harga maksimal Rp5.000')
        ->call('searchNearbyByVoice');

    $groups = collect($component->get('voiceSearchGroups'))->keyBy('key');
    $result = collect($groups['complete']['cafes'])->firstWhere('name', 'Cafe Tanpa Koordinat');

    expect($result)->not->toBeNull()
        ->and($result['distance_km'])->toBeNull()
        ->and($component->get('voiceSearchSummary'))->toContain('di semua lokasi');
});

it('matches Wi-Fi suffixes and the recorded 24-hour schedule from a natural request', function () {
    $openAllDay = Cafe::factory()->create([
        'name' => 'Cafe Buka 24 Jam',
        'has_wifi' => true,
        'is_24_hours' => true,
    ]);
    $notOpenAllDay = Cafe::factory()->create([
        'name' => 'Cafe Bukan 24 Jam',
        'has_wifi' => true,
        'is_24_hours' => false,
    ]);

    foreach ([$openAllDay, $notOpenAllDay] as $cafe) {
        MenuItem::query()->create([
            'cafe_id' => $cafe->id,
            'name' => 'Kopi',
            'price' => 4500,
            'stock' => 10,
            'is_active' => true,
        ]);
    }

    $component = Livewire::test(CafeRoulette::class)
        ->set('voiceCommand', 'Halo saya mau cari kafe yang ada wifinya dan buka 24 jam')
        ->call('searchNearbyByVoice');

    $groups = collect($component->get('voiceSearchGroups'))->keyBy('key');

    expect(collect($groups['complete']['cafes'])->pluck('name')->all())->toContain('Cafe Buka 24 Jam')
        ->and(collect($groups['partial']['cafes'])->pluck('name')->all())->toContain('Cafe Bukan 24 Jam');
});
