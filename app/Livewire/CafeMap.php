<?php

namespace App\Livewire;

use App\Enums\UserRole;
use App\Models\Cafe;
use App\Models\CafeLocationPoint;
use App\Services\CafeAddressService;
use App\Services\CafeMapAnalysisService;
use App\Services\CafeSearchService;
use App\Services\CafeVoiceSearchService;
use App\Services\OsrmRoutingService;
use App\Support\AuthenticatedUser;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use RuntimeException;

class CafeMap extends Component
{
    public bool $embedded = false;

    public string $activeMode = 'search';

    public string $voiceCommand = '';

    public array $activeFeatureKeys = [];

    public ?string $activeStreet = null;

    public ?string $activeCafeName = null;

    public ?float $userLatitude = null;

    public ?float $userLongitude = null;

    public ?string $filterMessage = null;

    public ?string $filterError = null;

    public ?string $routeMessage = null;

    public ?string $routeError = null;

    public ?array $randomCafe = null;

    public ?string $randomCafeMessage = null;

    public ?array $analysisResult = null;

    public function mount(bool $embedded = false): void
    {
        $this->embedded = $embedded;
    }

    public function switchMode(string $mode): void
    {
        if (! in_array($mode, ['search', 'random'], true)) {
            throw ValidationException::withMessages([
                'activeMode' => 'Pilihan pencarian tidak tersedia.',
            ]);
        }

        $this->activeMode = $mode;
        $this->filterMessage = null;
        $this->filterError = null;
        $this->routeMessage = null;
        $this->routeError = null;
        $this->analysisResult = null;
        $this->dispatch('cafe-map-route-cleared');

        if ($mode === 'random') {
            $this->voiceCommand = '';
            $this->activeFeatureKeys = [];
            $this->activeStreet = null;
            $this->activeCafeName = null;
            $this->randomCafe = null;
            $this->randomCafeMessage = null;
        } else {
            $this->randomCafe = null;
            $this->randomCafeMessage = null;
        }
    }

    public function applyVoiceCommand(): void
    {
        $this->validate([
            'voiceCommand' => ['required', 'string', 'min:3', 'max:500'],
        ]);
        $this->analysisResult = null;
        $this->activeMode = 'search';

        $voiceSearch = app(CafeVoiceSearchService::class);
        $features = $voiceSearch->requestedFeatures($this->voiceCommand);
        $street = $voiceSearch->streetFromCommand($this->voiceCommand);
        $cafeName = $voiceSearch->cafeNameFromCommand($this->voiceCommand);
        if ($street !== null) {
            $street = preg_match('/^(?:gang|gg\.?)/iu', $street) === 1
                ? 'Gang '.preg_replace('/^(?:gang|gg\.?)\s*/iu', '', $street)
                : 'Jalan '.preg_replace('/^(?:jalan|jl\.?|jln\.?)\s*/iu', '', $street);
        }

        if ($features === [] && $street === null && $cafeName === null) {
            $this->activeFeatureKeys = [];
            $this->activeStreet = null;
            $this->activeCafeName = null;
            $this->filterMessage = null;
            $this->filterError = 'Kriteria belum dikenali. Sebut nama kafe, fasilitas seperti Wi-Fi, atau nama jalan, misalnya “212 Coffee” atau “kafe di Jalan Juanda”.';
            $this->routeMessage = null;
            $this->routeError = null;
            $this->dispatch('cafe-map-route-cleared');
            $this->randomCafe = null;
            $this->randomCafeMessage = null;

            return;
        }

        $this->activeFeatureKeys = array_column($features, 'key');
        $this->activeStreet = $street;
        $this->activeCafeName = $cafeName;
        $criteria = array_column($features, 'label');
        if ($street !== null) {
            $criteria[] = 'alamat di sekitar '.$street;
        }
        if ($cafeName !== null) {
            $criteria[] = 'kafe bernama '.$cafeName;
        }
        $this->filterMessage = 'Filter diterapkan: '.implode(' dan ', $criteria).'.';
        $this->filterError = null;
        $this->routeMessage = null;
        $this->routeError = null;
        $this->dispatch('cafe-map-route-cleared');
        $this->randomCafe = null;
        $this->randomCafeMessage = null;
    }

    public function applySuggestedCommand(string $command): void
    {
        if (mb_strlen($command) < 3 || mb_strlen($command) > 500) {
            throw ValidationException::withMessages([
                'voiceCommand' => 'Contoh pencarian harus berisi 3 sampai 500 karakter.',
            ]);
        }

        $this->voiceCommand = $command;
        $this->applyVoiceCommand();
    }

    public function filterByStreet(string $street): void
    {
        $knownStreets = collect($this->streetAnalysis())
            ->pluck('name')
            ->all();

        if (! in_array($street, $knownStreets, true) || $street === 'Nama jalan belum tercantum') {
            throw ValidationException::withMessages([
                'voiceCommand' => 'Nama jalan tidak tersedia pada data kafe publik.',
            ]);
        }

        $this->voiceCommand = 'Cari kafe di '.$street;
        $this->activeMode = 'search';
        $this->analysisResult = null;
        $this->activeStreet = $street;
        $this->activeCafeName = null;
        $this->activeFeatureKeys = [];
        $this->filterMessage = 'Menampilkan kafe dengan alamat yang mencantumkan '.$street.'.';
        $this->filterError = null;
        $this->randomCafe = null;
        $this->randomCafeMessage = null;
        $this->routeMessage = null;
        $this->routeError = null;
        $this->dispatch('cafe-map-route-cleared');
    }

    public function pickRandomCafe(): void
    {
        $this->activeMode = 'random';
        $this->analysisResult = null;
        $this->voiceCommand = '';
        $this->activeFeatureKeys = [];
        $this->activeStreet = null;
        $this->activeCafeName = null;
        $this->filterMessage = null;
        $this->filterError = null;
        $this->routeMessage = null;
        $this->routeError = null;
        $this->dispatch('cafe-map-route-cleared');

        $query = Cafe::query()
            ->where('status', 'published')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [-90, 90])
            ->whereBetween('longitude', [-180, 180])
            ->with('city:id,name');
        $cafe = app(CafeSearchService::class)
            ->scopeOpenNow($query)
            ->inRandomOrder()
            ->first([
                'id',
                'name',
                'slug',
                'city_id',
                'address',
                'latitude',
                'longitude',
                'image_path',
                'images',
            ]);

        $this->randomCafe = $cafe ? [
            'id' => (int) $cafe->id,
            'name' => $cafe->name,
            'city' => $cafe->city?->name ?? 'Samarinda',
            'address' => $cafe->address,
            'latitude' => (float) $cafe->latitude,
            'longitude' => (float) $cafe->longitude,
            'image' => $cafe->processed_images[0] ?? asset('wadahngopi.png'),
            'url' => route('cafes.show', $cafe->slug),
        ] : null;
        $this->randomCafeMessage = $cafe
            ? 'Pilihan acak ditemukan dari kafe yang terdata buka saat ini.'
            : 'Belum ada kafe berkoordinat yang terdata buka saat ini. Coba lagi nanti atau gunakan pencarian.';

        if ($this->randomCafe !== null) {
            $this->dispatch('cafe-map-focus-cafe', cafe: $this->randomCafe);
        }
    }

    public function clearVoiceFilters(): void
    {
        $this->analysisResult = null;
        $this->voiceCommand = '';
        $this->activeFeatureKeys = [];
        $this->activeStreet = null;
        $this->activeCafeName = null;
        $this->filterMessage = null;
        $this->filterError = null;
        $this->routeMessage = null;
        $this->routeError = null;
        $this->dispatch('cafe-map-route-cleared');
        $this->randomCafe = null;
        $this->randomCafeMessage = null;
    }

    public function setUserLocation(float $latitude, float $longitude): void
    {
        if (
            ! is_finite($latitude)
            || ! is_finite($longitude)
            || $latitude < -90
            || $latitude > 90
            || $longitude < -180
            || $longitude > 180
        ) {
            throw ValidationException::withMessages([
                'location' => 'Koordinat lokasi tidak valid. Coba ambil lokasi kembali.',
            ]);
        }

        $this->userLatitude = $latitude;
        $this->userLongitude = $longitude;
        $this->analysisResult = null;
        $this->routeMessage = null;
        $this->routeError = null;
        $this->dispatch('cafe-map-route-cleared');
        $this->dispatch('cafe-map-origin-updated', latitude: $latitude, longitude: $longitude);
    }

    public function calculateRoute(int $cafeId): void
    {
        $this->routeMessage = null;
        $this->routeError = null;
        $this->dispatch('cafe-map-route-cleared');

        if ($this->userLatitude === null || $this->userLongitude === null) {
            $this->routeError = 'Ambil lokasi perangkat terlebih dahulu untuk melihat rute.';

            return;
        }

        $rateLimitKey = 'cafe-map-route:'.hash('sha256', (string) request()->ip());
        if (RateLimiter::tooManyAttempts($rateLimitKey, 10)) {
            $this->routeError = 'Terlalu banyak permintaan rute. Tunggu sebentar lalu coba lagi.';

            return;
        }
        RateLimiter::hit($rateLimitKey, 60);

        $cafe = Cafe::query()
            ->where('status', 'published')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [-90, 90])
            ->whereBetween('longitude', [-180, 180])
            ->find($cafeId);

        if (! $cafe) {
            $this->routeError = 'Kafe tidak ditemukan atau belum memiliki koordinat yang valid.';

            return;
        }

        try {
            $route = app(OsrmRoutingService::class)->route(
                $this->userLatitude,
                $this->userLongitude,
                (float) $cafe->latitude,
                (float) $cafe->longitude,
            );
        } catch (ConnectionException|RuntimeException $exception) {
            report($exception);
            $this->routeError = $exception->getMessage();

            return;
        }

        $distanceKilometers = $route['distance_meters'] / 1000;
        $durationMinutes = (int) ceil($route['duration_seconds'] / 60);
        $this->routeMessage = sprintf(
            'Rute berkendara ke %s: %s km melalui jaringan jalan, sekitar %d menit. Estimasi tidak memakai lalu lintas waktu nyata.',
            $cafe->name,
            number_format($distanceKilometers, 1, ',', '.'),
            $durationMinutes,
        );
        $this->dispatch('cafe-map-route-updated', route: $route, cafeName: $cafe->name);
    }

    public function analyzeMapData(): void
    {
        $matchingCafes = $this->mapCafePayload();
        $referenceCafes = $this->mapCafePayload(false);
        $activeFeatures = app(CafeVoiceSearchService::class)->featuresForKeys($this->activeFeatureKeys);
        $criteria = array_column($activeFeatures, 'label');
        if ($this->activeStreet !== null) {
            $criteria[] = $this->activeStreet;
        }
        if ($this->activeCafeName !== null) {
            $criteria[] = 'kafe bernama '.$this->activeCafeName;
        }
        $userLocationSet = $this->userLatitude !== null && $this->userLongitude !== null;
        $locationOnly = $userLocationSet && $criteria === [] && trim($this->voiceCommand) === '';
        if ($locationOnly) {
            $criteria[] = 'Lokasi saya';
        }
        $requestRecognized = $this->filterError === null;
        $requestFiltered = $criteria !== [] || trim($this->voiceCommand) !== '';
        $requestResultCount = $requestRecognized ? count($matchingCafes) : 0;
        $usedComparisonData = $requestFiltered && $requestResultCount === 0;
        $analysisCafes = $requestFiltered && ($requestResultCount === 0)
            ? $referenceCafes
            : $matchingCafes;
        $requestMatches = $requestRecognized ? $matchingCafes : [];
        $recommendationCandidates = $requestMatches;
        if ($usedComparisonData && $requestRecognized && $activeFeatures !== []) {
            $recommendationCandidates = collect($referenceCafes)
                ->filter(fn (array $cafe): bool => $cafe['matched_features'] !== [])
                ->values()
                ->all();
        }

        $this->analysisResult = app(CafeMapAnalysisService::class)->analyze(
            $analysisCafes,
            [
                'request' => trim($this->voiceCommand),
                'criteria' => $criteria,
                'request_recognized' => $requestRecognized,
                'filtered' => $requestFiltered,
                'result_count' => $requestResultCount,
                'available_cafe_count' => count($referenceCafes),
                'used_comparison_data' => $usedComparisonData,
                'matching_cafes' => $requestMatches,
                'recommendation_candidates' => $recommendationCandidates,
                'requested_features' => array_column($activeFeatures, 'label'),
                'street' => $this->activeStreet,
                'cafe_name' => $this->activeCafeName,
                'location_only' => $locationOnly,
                'user_location_set' => $userLocationSet,
            ],
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function mapCafePayload(bool $applyFilters = true): array
    {
        $voiceSearch = app(CafeVoiceSearchService::class);
        $addressSearch = app(CafeAddressService::class);
        $requestedFeatures = $voiceSearch->featuresForKeys($this->activeFeatureKeys);
        $canSeeQgisData = UserRole::fromUserValue(AuthenticatedUser::get()?->role) === UserRole::Developer;
        $columns = [
            'id',
            'name',
            'slug',
            'city_id',
            'address',
            'description',
            'latitude',
            'longitude',
            'has_wifi',
            'is_24_hours',
            'wfc_avg_score',
            'wfc_review_count',
            'image_path',
            'images',
        ];

        if ($canSeeQgisData) {
            $columns[] = 'qgis_nearest_road_name';
            $columns[] = 'qgis_nearest_road_distance_meters';
        }

        return Cafe::query()
            ->where('status', 'published')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [-90, 90])
            ->whereBetween('longitude', [-180, 180])
            ->with(['facilities:id,cafe_id,name', 'city:id,name'])
            ->get($columns)
            ->map(function (Cafe $cafe) use ($requestedFeatures, $addressSearch, $voiceSearch, $canSeeQgisData, $applyFilters): ?array {
                $matches = $requestedFeatures === []
                    ? ['matched' => [], 'missing' => []]
                    : $voiceSearch->matchFeatures($cafe, $requestedFeatures);

                if ($applyFilters && $requestedFeatures !== [] && $matches['matched'] === []) {
                    return null;
                }

                $score = $requestedFeatures === []
                    ? null
                    : (int) round(count($matches['matched']) / count($requestedFeatures) * 100);
                $analysisFeatures = $cafe->facilities->pluck('name')->all();
                if ($cafe->has_wifi) {
                    $analysisFeatures[] = 'Wi-Fi';
                }
                if ($cafe->is_24_hours) {
                    $analysisFeatures[] = 'Buka 24 jam';
                }

                return [
                    'id' => (int) $cafe->id,
                    'name' => $cafe->name,
                    'url' => route('cafes.show', $cafe->slug),
                    'address' => $cafe->address,
                    'street' => $addressSearch->streetFromAddress($cafe->address),
                    'city' => $cafe->city?->name ?? 'Kedai Kopi',
                    'latitude' => (float) $cafe->latitude,
                    'longitude' => (float) $cafe->longitude,
                    'distance_km' => $this->userLatitude === null || $this->userLongitude === null
                        ? null
                        : $this->distanceInKilometers(
                            $this->userLatitude,
                            $this->userLongitude,
                            (float) $cafe->latitude,
                            (float) $cafe->longitude,
                        ),
                    'qgis_nearest_road_name' => $canSeeQgisData ? $cafe->qgis_nearest_road_name : null,
                    'qgis_nearest_road_distance_meters' => ! $canSeeQgisData || $cafe->qgis_nearest_road_distance_meters === null
                        ? null
                        : (float) $cafe->qgis_nearest_road_distance_meters,
                    'image' => $cafe->processed_images[0] ?? asset('wadahngopi.png'),
                    'facilities' => $cafe->facilities->pluck('name')->values()->all(),
                    'analysis_features' => $analysisFeatures,
                    'matched_features' => $matches['matched'],
                    'missing_features' => $matches['missing'],
                    'match_score' => $score,
                    'wfc_avg_score' => (float) $cafe->wfc_avg_score,
                    'wfc_review_count' => (int) $cafe->wfc_review_count,
                ];
            })
            ->filter()
            ->when($applyFilters && $this->activeStreet !== null, fn ($cafes) => $cafes->filter(
                fn (array $cafe): bool => $cafe['street'] !== null
                    && $addressSearch->normalizeStreet($cafe['street'])
                        === $addressSearch->normalizeStreet($this->activeStreet)
            ))
            ->when($applyFilters && $this->activeCafeName !== null, fn ($cafes) => $cafes->filter(
                fn (array $cafe): bool => $addressSearch->normalizeStreet($cafe['name'])
                    === $addressSearch->normalizeStreet($this->activeCafeName)
            ))
            ->sortByDesc('match_score')
            ->values()
            ->all();
    }

    private function distanceInKilometers(
        float $originLatitude,
        float $originLongitude,
        float $destinationLatitude,
        float $destinationLongitude,
    ): float {
        $latitudeDelta = deg2rad($destinationLatitude - $originLatitude);
        $longitudeDelta = deg2rad($destinationLongitude - $originLongitude);
        $originLatitudeRadians = deg2rad($originLatitude);
        $destinationLatitudeRadians = deg2rad($destinationLatitude);
        $a = sin($latitudeDelta / 2) ** 2
            + cos($originLatitudeRadians)
            * cos($destinationLatitudeRadians)
            * sin($longitudeDelta / 2) ** 2;
        $centralAngle = 2 * atan2(sqrt($a), sqrt(max(0, 1 - $a)));

        return 6371 * $centralAngle;
    }

    /**
     * @return list<array{name: string, count: int, cafes: list<array{id: int, name: string, address: ?string}>}>
     */
    private function streetAnalysis(): array
    {
        return app(CafeAddressService::class)->groupByStreet(
            Cafe::query()
                ->where('status', 'published')
                ->orderBy('name')
                ->get(['id', 'name', 'address'])
        );
    }

    private function publicCafeCount(): int
    {
        return Cafe::query()->where('status', 'published')->count();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function additionalMapLocationsPayload(): array
    {
        return CafeLocationPoint::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [-90, 90])
            ->whereBetween('longitude', [-180, 180])
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'address', 'latitude', 'longitude', 'google_maps_url'])
            ->map(static fn (CafeLocationPoint $location): array => [
                'id' => (int) $location->id,
                'point_type' => 'additional',
                'name' => $location->name,
                'category' => 'Lokasi tambahan · bukan kafe',
                'address' => $location->address,
                'latitude' => (float) $location->latitude,
                'longitude' => (float) $location->longitude,
                'google_maps_url' => $location->google_maps_url,
            ])
            ->all();
    }

    public function render()
    {
        $mapCafes = $this->mapCafePayload();
        $mapLocations = $this->additionalMapLocationsPayload();
        $activeFeatures = $this->activeFeatureKeys === []
            ? []
            : app(CafeVoiceSearchService::class)->featuresForKeys($this->activeFeatureKeys);
        $analysisCriteria = array_column($activeFeatures, 'label');
        if ($this->activeStreet !== null) {
            $analysisCriteria[] = $this->activeStreet;
        }
        if ($this->activeCafeName !== null) {
            $analysisCriteria[] = 'kafe bernama '.$this->activeCafeName;
        }
        $hasActiveCriteria = $activeFeatures !== []
            || $this->activeStreet !== null
            || $this->activeCafeName !== null;
        $this->dispatch('cafe-map-cafes-updated', cafes: $mapCafes, locations: $mapLocations);

        return view('livewire.cafe-map', [
            'mapCafes' => $mapCafes,
            'mapLocations' => $mapLocations,
            'publishedCafeCount' => $this->publicCafeCount(),
            'activeFeatures' => $activeFeatures,
            'analysisCriteria' => $analysisCriteria,
            'hasActiveCriteria' => $hasActiveCriteria,
            'analysisResult' => $this->analysisResult,
        ]);
    }
}
