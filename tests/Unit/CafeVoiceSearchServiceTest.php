<?php

use App\Models\Cafe;
use App\Services\CafeVoiceSearchService;

it('parses Indonesian price formats and keeps the configured fallback', function () {
    $service = new CafeVoiceSearchService;

    expect($service->budgetFromCommand('Cari Wi-Fi harga maksimal Rp5.000', 5000))->toBe(5000)
        ->and($service->budgetFromCommand('Wi-Fi, harga di bawah 10 ribu', 5000))->toBe(10000)
        ->and($service->budgetFromCommand('Wi-Fi dan mushola', 5000))->toBe(5000);
});

it('extracts city-only locations from search requests', function () {
    $service = new CafeVoiceSearchService;

    expect($service->locationFromCommand('Cari kafe di Samarinda yang ada Wi-Fi-nya'))->toBe('Samarinda')
        ->and($service->locationFromCommand('Saya cari kafe di Kota Samarinda'))->toBe('Samarinda')
        ->and($service->locationFromCommand('Samarinda saja'))->toBe('Samarinda')
        ->and($service->locationFromCommand('Cari kafe dengan Wi-Fi'))->toBeNull()
        ->and($service->locationFromCommand('Cari kafe di area outdoor'))->toBeNull()
        ->and($service->locationFromCommand('Ada kafe yang dekat dengan lokasi saya saat ini nggak'))->toBeNull();
});

it('extracts cafe names from natural address questions', function () {
    $service = new CafeVoiceSearchService;

    expect($service->cafeNameFromAddressQuestion('212 Coffee itu di jalan mana?'))->toBe('212 Coffee')
        ->and($service->cafeNameFromAddressQuestion('Alamat 212 Coffee di mana?'))->toBe('212 Coffee')
        ->and($service->cafeNameFromAddressQuestion('Di mana alamat kafe 212 Coffee?'))->toBe('212 Coffee')
        ->and($service->cafeNameFromAddressQuestion('Saya mau tau lokasi Titik Koma itu di jalan apa?'))->toBe('Titik Koma')
        ->and($service->cafeNameFromAddressQuestion('Boleh tahu alamat dari Titik Koma?'))->toBe('Titik Koma')
        ->and($service->cafeNameFromAddressQuestion('Titik Koma jalannya di mana?'))->toBe('Titik Koma')
        ->and($service->cafeNameFromAddressQuestion('Titik Koma ini ada di jalan apa?'))->toBe('Titik Koma')
        ->and($service->cafeNameFromAddressQuestion('Di mana Titik Koma lokasinya?'))->toBe('Titik Koma')
        ->and($service->cafeNameFromAddressQuestion('Aku mau tau 212 Coffee itu di jalan mana?'))->toBe('212 Coffee')
        ->and($service->cafeNameFromAddressQuestion('Ada kafe yang dekat dengan lokasi saya saat ini nggak?'))->toBeNull()
        ->and($service->cafeNameFromAddressQuestion('Samarinda'))->toBeNull();
});

it('recognizes general recommendations without requiring exact phrasing', function () {
    $service = new CafeVoiceSearchService;

    expect($service->isGeneralRecommendationRequest('Boleh rekomendasi kafe dong?'))->toBeTrue()
        ->and($service->isGeneralRecommendationRequest('Saya ingin cari tempat ngopi'))->toBeTrue()
        ->and($service->isGeneralRecommendationRequest('Halo, apa kabar?'))->toBeFalse();
});

it('extracts street locations from natural cafe questions', function () {
    $service = new CafeVoiceSearchService;

    expect($service->streetFromCommand('Apakah ada kafe di Jalan Bung Tomong Samarinda?'))
        ->toBe('Bung Tomong Samarinda')
        ->and($service->streetFromCommand('Saya mau cari kafe di Jl. Antasari dong'))
        ->toBe('Antasari')
        ->and($service->streetFromCommand('Ada kafe di Jalan Antasari atau Bung Tomo?'))
        ->toBe('Antasari atau Bung Tomo')
        ->and($service->streetFromCommand('Cari kafe di Samarinda'))
        ->toBeNull();
});

it('matches cafes that record Wi-Fi and 24-hour availability', function () {
    $cafe = new Cafe;
    $cafe->setAttribute('description', 'Suasana cozy dan nyaman untuk nongkrong.');
    $cafe->setAttribute('has_wifi', true);
    $cafe->setAttribute('is_24_hours', true);
    $cafe->setRelation('facilities', collect());

    $matches = (new CafeVoiceSearchService)->matchFeatures($cafe, [
        ['key' => 'wifi', 'label' => 'Wi-Fi', 'aliases' => ['wifi']],
        ['key' => 'open_24_hours', 'label' => 'Buka 24 jam', 'aliases' => ['24 jam']],
        ['key' => 'cozy', 'label' => 'Suasana cozy/nyaman', 'aliases' => ['cozy', 'nyaman']],
    ]);

    expect($matches)->toBe([
        'matched' => ['Wi-Fi', 'Buka 24 jam', 'Suasana cozy/nyaman'],
        'missing' => [],
    ]);
});

it('matches short facility names as whole words instead of substrings', function () {
    $cafe = new Cafe;
    $cafe->setAttribute('description', null);
    $cafe->setRelation('facilities', collect([['name' => 'Track list']]));

    $matches = (new CafeVoiceSearchService)->matchFeatures($cafe, [
        ['key' => 'ac', 'label' => 'AC', 'aliases' => ['ac', 'air conditioner']],
    ]);

    expect($matches)->toBe([
        'matched' => [],
        'missing' => ['AC'],
    ]);
});
