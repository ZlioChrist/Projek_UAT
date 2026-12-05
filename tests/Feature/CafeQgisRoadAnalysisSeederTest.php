<?php

use App\Models\Cafe;
use App\Models\City;
use App\Models\User;
use Database\Seeders\CafeQgisRoadAnalysisSeeder;

it('imports nearest-road QGIS values by cafe slug and preserves unnamed roads', function () {
    $file = fopen(database_path('data/cafe-qgis-road-analysis.csv'), 'rb');
    expect($file)->not->toBeFalse();

    fgetcsv($file);
    $slugs = [];
    while (($columns = fgetcsv($file)) !== false) {
        $slugs[] = $columns[0];
    }
    fclose($file);

    $city = City::factory()->create();
    $owner = User::factory()->create();
    foreach ($slugs as $slug) {
        Cafe::factory()->create([
            'slug' => $slug,
            'city_id' => $city->id,
            'owner_id' => $owner->id,
        ]);
    }

    app(CafeQgisRoadAnalysisSeeder::class)->run();

    $namedCafe = Cafe::query()->where('slug', '28-coffee-samarinda-arh')->firstOrFail();
    expect($namedCafe->qgis_nearest_road_name)->toBe('Jalan Arif Rahman Hakim')
        ->and((float) $namedCafe->qgis_nearest_road_distance_meters)->toBe(7.15);

    $unnamedCafe = Cafe::query()->where('slug', '212-coffee-space')->firstOrFail();
    expect($unnamedCafe->qgis_nearest_road_name)->toBeNull()
        ->and((float) $unnamedCafe->qgis_nearest_road_distance_meters)->toBe(9.88);
});
