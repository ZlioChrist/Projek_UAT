<?php

namespace Database\Seeders;

use App\Models\Cafe;
use App\Models\CafeLocationPoint;
use App\Models\Facility;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatasetCafeFacilitiesSeeder extends Seeder
{
    public function run(): void
    {
        $datasetPath = database_path('data/cafe-facilities-coordinates.json');
        $dataset = json_decode(file_get_contents($datasetPath), true, 512, JSON_THROW_ON_ERROR);
        $cafeRows = $dataset['cafes'] ?? [];
        $locationRows = $dataset['additional_map_locations'] ?? [];
        $cafeIds = array_column($cafeRows, 'id');
        $facilityCount = array_sum(array_map(
            static fn (array $cafe): int => count($cafe['facilities'] ?? []),
            $cafeRows,
        ));

        if (count($cafeRows) !== 73 || count(array_unique($cafeIds)) !== 73) {
            throw new RuntimeException('Dataset must contain exactly 73 unique cafe records.');
        }

        if ($facilityCount !== 424 || count($locationRows) !== 1) {
            throw new RuntimeException('Dataset facility or additional map location count is invalid.');
        }

        $cafes = Cafe::query()->whereIn('id', $cafeIds)->get()->keyBy('id');

        if ($cafes->count() !== count($cafeRows)) {
            throw new RuntimeException('Not all cafe IDs from the dataset exist in the database.');
        }

        foreach ($cafeRows as $row) {
            $cafe = $cafes->get($row['id']);
            $matchesDataset = $cafe->slug === $row['slug'] && $cafe->name === $row['name'];
            $knownKopiKomakIdentity = $row['id'] === 26
                && $row['slug'] === 'kopi-komak'
                && $row['name'] === 'Kopi Komak'
                && $cafe->name === 'Kopi Komak'
                && in_array($cafe->slug, ['kopi-komak', 'kopi-komar'], true);

            if (! $matchesDataset && ! $knownKopiKomakIdentity) {
                throw new RuntimeException("Cafe identity mismatch for dataset ID {$row['id']}.");
            }
        }

        DB::transaction(function () use ($cafeRows, $cafeIds, $cafes, $locationRows): void {
            $timestamp = now();
            $facilityRecords = [];

            foreach ($cafeRows as $row) {
                $cafe = $cafes->get($row['id']);
                if ($row['id'] === 26 && $cafe->slug !== $row['slug']) {
                    Cache::forget("cafe_{$cafe->slug}");
                    $cafe->slug = $row['slug'];
                }

                $cafe->address = $row['address'];
                $cafe->latitude = $row['latitude'];
                $cafe->longitude = $row['longitude'];
                $cafe->google_maps_url = $row['google_maps_url'];
                $cafe->save();

                foreach ($row['facilities'] as $name) {
                    $facilityRecords[] = [
                        'cafe_id' => $cafe->id,
                        'name' => $name,
                        'icon' => config('facilities.catalog')[$name] ?? 'ph ph-check-circle',
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];
                }
            }

            Facility::query()->whereIn('cafe_id', $cafeIds)->delete();
            if ($facilityRecords !== []) {
                Facility::query()->insert($facilityRecords);
            }

            foreach ($locationRows as $row) {
                CafeLocationPoint::updateOrCreate(
                    ['slug' => $row['slug']],
                    [
                        'name' => $row['name'],
                        'address' => $row['address'],
                        'latitude' => $row['latitude'],
                        'longitude' => $row['longitude'],
                        'google_maps_url' => $row['google_maps_url'],
                    ],
                );
            }
        });

        $this->command?->info('Dataset applied: 73 cafe coordinates, 424 facilities, and 1 additional map location.');
    }
}
