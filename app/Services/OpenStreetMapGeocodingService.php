<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenStreetMapGeocodingService
{
    /**
     * @return array{latitude: float, longitude: float, formatted_address: string}
     */
    public function geocode(string $address): array
    {
        $normalizedAddress = preg_replace('/\s+/', ' ', mb_strtolower(trim($address))) ?? '';
        $cacheKey = 'geocoding:nominatim:'.hash('sha256', $normalizedAddress);

        return Cache::remember($cacheKey, now()->addDays(30), function () use ($address): array {
            try {
                $result = Cache::lock('geocoding:nominatim:request-lock', 15)->block(10, function () use ($address): array {
                    $lastRequestAt = Cache::get('geocoding:nominatim:last-request-at');
                    if (is_numeric($lastRequestAt)) {
                        $waitMicroseconds = 1_000_000 - (int) ((microtime(true) - (float) $lastRequestAt) * 1_000_000);
                        if ($waitMicroseconds > 0) {
                            usleep($waitMicroseconds);
                        }
                    }

                    Cache::put('geocoding:nominatim:last-request-at', microtime(true), now()->addMinute());

                    return $this->requestLocation($address);
                });
            } catch (ConnectionException $exception) {
                throw new RuntimeException('OpenStreetMap tidak dapat dihubungi. Periksa koneksi internet lalu coba lagi.', previous: $exception);
            } catch (\Illuminate\Contracts\Cache\LockTimeoutException $exception) {
                throw new RuntimeException('Pencarian alamat sedang sibuk. Tunggu sebentar lalu coba lagi.', previous: $exception);
            }

            return $result;
        });
    }

    /**
     * @return array{latitude: float, longitude: float, formatted_address: string}
     */
    private function requestLocation(string $address): array
    {
        try {
            $response = Http::acceptJson()
                ->withHeaders([
                    'User-Agent' => 'WadahNgopi/1.0 ('.config('app.url').')',
                    'Referer' => config('app.url'),
                ])
                ->connectTimeout(3)
                ->timeout(8)
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $address,
                    'format' => 'jsonv2',
                    'addressdetails' => 0,
                    'limit' => 1,
                    'countrycodes' => 'id',
                    'accept-language' => 'id',
                ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('OpenStreetMap tidak dapat dihubungi. Periksa koneksi internet lalu coba lagi.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Layanan pencarian alamat OpenStreetMap sedang bermasalah. Coba lagi beberapa saat.');
        }

        $results = $response->json();
        $result = is_array($results) ? ($results[0] ?? null) : null;

        if (! is_array($result)) {
            throw new RuntimeException('Alamat tidak ditemukan. Coba tambahkan nama kota atau periksa ejaannya.');
        }

        $latitude = $result['lat'] ?? null;
        $longitude = $result['lon'] ?? null;

        if (
            ! is_numeric($latitude)
            || ! is_numeric($longitude)
            || ! is_finite((float) $latitude)
            || ! is_finite((float) $longitude)
            || (float) $latitude < -90
            || (float) $latitude > 90
            || (float) $longitude < -180
            || (float) $longitude > 180
        ) {
            throw new RuntimeException('OpenStreetMap mengembalikan koordinat yang tidak valid. Coba gunakan lokasi GPS.');
        }

        return [
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
            'formatted_address' => (string) ($result['display_name'] ?? $address),
        ];
    }
}
