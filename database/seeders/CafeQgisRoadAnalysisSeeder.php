<?php

namespace Database\Seeders;

use App\Models\Cafe;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CafeQgisRoadAnalysisSeeder extends Seeder
{
    private const HEADERS = [
        'slug',
        'qgis_nearest_road_name',
        'qgis_nearest_road_distance_meters',
    ];

    public function run(): void
    {
        $rows = $this->readRows();
        $cafes = Cafe::query()
            ->whereIn('slug', array_keys($rows))
            ->get()
            ->keyBy('slug');
        $missingSlugs = array_values(array_diff(array_keys($rows), $cafes->keys()->all()));

        if ($missingSlugs !== []) {
            throw new RuntimeException(
                'QGIS road analysis references cafes not found by slug: '.implode(', ', $missingSlugs)
            );
        }

        DB::transaction(function () use ($rows, $cafes): void {
            foreach ($rows as $slug => $attributes) {
                $cafe = $cafes->get($slug);
                $cafe->fill($attributes)->saveQuietly();
                Cache::forget("cafe_{$cafe->slug}");
            }
        });

        $this->command?->info(sprintf('Applied QGIS nearest-road data to %d cafes.', count($rows)));
    }

    /**
     * @return array<string, array{qgis_nearest_road_name: ?string, qgis_nearest_road_distance_meters: ?float}>
     */
    private function readRows(): array
    {
        $path = database_path('data/cafe-qgis-road-analysis.csv');
        $file = fopen($path, 'rb');

        if ($file === false) {
            throw new RuntimeException("Unable to read QGIS road analysis CSV at {$path}.");
        }

        try {
            $headers = fgetcsv($file);
            if ($headers === false) {
                throw new RuntimeException('QGIS road analysis CSV is empty.');
            }

            $headers[0] = ltrim($headers[0], "\xEF\xBB\xBF");
            if (array_map('trim', $headers) !== self::HEADERS) {
                throw new RuntimeException('QGIS road analysis CSV has an unexpected header.');
            }

            $rows = [];
            $line = 1;
            while (($columns = fgetcsv($file)) !== false) {
                $line++;
                if (count($columns) !== count(self::HEADERS)) {
                    throw new RuntimeException("QGIS road analysis CSV has an invalid row at line {$line}.");
                }

                [$slug, $roadName, $distance] = array_map('trim', $columns);
                if ($slug === '' || array_key_exists($slug, $rows)) {
                    throw new RuntimeException("QGIS road analysis CSV has a blank or duplicate slug at line {$line}.");
                }

                if ($distance === '' || ! is_numeric($distance) || (float) $distance < 0) {
                    throw new RuntimeException("QGIS road analysis CSV has an invalid distance at line {$line}.");
                }

                $rows[$slug] = [
                    'qgis_nearest_road_name' => $roadName !== '' ? $roadName : null,
                    'qgis_nearest_road_distance_meters' => (float) $distance,
                ];
            }

            if ($rows === []) {
                throw new RuntimeException('QGIS road analysis CSV contains no cafe records.');
            }

            return $rows;
        } finally {
            fclose($file);
        }
    }
}