<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OsrmRoutingService
{
    /**
     * @return array{geometry: array{type: string, coordinates: list<array{0: float, 1: float}>}, distance_meters: float, duration_seconds: float}
     */
    public function route(float $originLatitude, float $originLongitude, float $destinationLatitude, float $destinationLongitude): array
    {
        $coordinates = implode(';', [
            "{$originLongitude},{$originLatitude}",
            "{$destinationLongitude},{$destinationLatitude}",
        ]);
        $baseUrl = rtrim((string) config('services.osrm.url'), '/');

        if ($baseUrl === '') {
            throw new RuntimeException('Layanan rute jalan belum dikonfigurasi.');
        }

        $response = Http::acceptJson()
            ->connectTimeout(3)
            ->timeout(10)
            ->get("{$baseUrl}/route/v1/driving/{$coordinates}", [
                'overview' => 'full',
                'geometries' => 'geojson',
                'steps' => 'false',
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Layanan rute jalan tidak dapat dihubungi. Coba lagi nanti.');
        }

        $result = $response->json();
        $route = is_array($result) ? ($result['routes'][0] ?? null) : null;
        $geometry = is_array($route) ? ($route['geometry'] ?? null) : null;
        $routeCoordinates = is_array($geometry) ? ($geometry['coordinates'] ?? null) : null;
        $distance = is_array($route) ? ($route['distance'] ?? null) : null;
        $duration = is_array($route) ? ($route['duration'] ?? null) : null;

        if (
            ! is_array($result)
            || ($result['code'] ?? null) !== 'Ok'
            || ! is_array($geometry)
            || ($geometry['type'] ?? null) !== 'LineString'
            || ! is_array($routeCoordinates)
            || count($routeCoordinates) < 2
            || ! is_numeric($distance)
            || ! is_numeric($duration)
        ) {
            throw new RuntimeException('Rute jalan tidak ditemukan untuk lokasi tersebut.');
        }

        foreach ($routeCoordinates as $coordinate) {
            if (
                ! is_array($coordinate)
                || count($coordinate) !== 2
                || ! is_numeric($coordinate[0])
                || ! is_numeric($coordinate[1])
            ) {
                throw new RuntimeException('Data jalur yang diterima dari layanan rute tidak valid.');
            }
        }

        return [
            'geometry' => [
                'type' => 'LineString',
                'coordinates' => array_map(
                    static fn (array $coordinate): array => [(float) $coordinate[0], (float) $coordinate[1]],
                    $routeCoordinates,
                ),
            ],
            'distance_meters' => (float) $distance,
            'duration_seconds' => (float) $duration,
        ];
    }

}
