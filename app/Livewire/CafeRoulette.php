<?php

namespace App\Livewire;

use App\Models\Cafe;
use App\Services\CafeSearchService;
use App\Services\CafeVoiceSearchService;
use App\Services\GeminiCafeSearchIntentService;
use App\Services\OpenStreetMapGeocodingService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use UnexpectedValueException;
use Livewire\Component;

class CafeRoulette extends Component
{
    public bool $isOpen = false;

    public array $candidates = [];

    public ?array $winner = null;

    public bool $isSpinning = false;

    public int $lastSpinAt = 0;

    public string $voiceCommand = '';

    public string $voiceLocationAddress = '';

    public int $maxMenuPrice = 0;

    public ?float $voiceLatitude = null;

    public ?float $voiceLongitude = null;

    public string $voiceSearchLocationLabel = '';

    public ?string $voiceSearchError = null;

    public ?string $voiceSearchSummary = null;

    public array $voiceSearchGroups = [];

    /**
     * Spin the roulette — fetch random open cafes.
     * Rate-limited: minimum 2 seconds between spins.
     */
    public function spin(): void
    {
        // Server-side absolutely strict rate limit via Facade (mencegah bypass state browser)
        $rateLimitKey = 'roulette_spin:' . request()->ip();

        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($rateLimitKey, 1)) {
            $this->addError('spin', 'Sabar ya, sistem terlalu sibuk. Tunggu sebentar!');
            return;
        }

        // Atur cooldown 2 detik
        \Illuminate\Support\Facades\RateLimiter::hit($rateLimitKey, 2);

        $this->lastSpinAt = now()->timestamp;

        $searchService = app(CafeSearchService::class);

        // Optimization: Use cached random IDs instead of inRandomOrder()
        $allIds = cache()->remember('active_cafe_ids', 600, function () {
            return Cafe::where('status', 'published')->pluck('id')->toArray();
        });

        if (empty($allIds)) {
            $this->candidates = [];
            $this->winner = null;

            return;
        }

        // Pick up to 15 random IDs safely (handles case where fewer exist)
        $sampleSize = min(count($allIds), 15);
        if ($sampleSize === 0) {
            $this->candidates = [];
            $this->winner = null;

            return;
        }
        $randomIds = collect($allIds)->random($sampleSize)->toArray();

        // Fetch published cafes that are currently open (slim select for performance)
        $query = Cafe::query()
            ->whereIn('id', $randomIds)
            ->where('status', 'published')
            ->select(['id', 'name', 'slug', 'address', 'city_id', 'image_path', 'images', 'is_24_hours', 'operating_hours', 'weekday_open', 'weekday_close', 'weekend_open', 'weekend_close'])
            ->with(['city:id,name']);

        // Apply openNow scope
        $query = $searchService->scopeOpenNow($query);

        $cafes = $query->get()->shuffle()->take(8);

        if ($cafes->isEmpty()) {
            $this->candidates = [];
            $this->winner = null;

            return;
        }

        $this->candidates = $cafes->map(function (Cafe $cafe) {
            $images = $cafe->processed_images;
            $firstImage = count($images) > 0
                ? $images[0]
                : asset('wadahngopi.png');

            return [
                'id' => $cafe->id,
                'name' => $cafe->name,
                'slug' => $cafe->slug,
                'image' => $firstImage,
                'address' => $cafe->address,
                'city' => $cafe->city?->name ?? '',
                'is_open' => $cafe->is_open,
                'url' => route('cafes.show', $cafe->slug),
            ];
        })->values()->toArray();

        // Winner = truly random pick from candidates
        $winnerIdx = random_int(0, count($this->candidates) - 1);
        $this->winner = $this->candidates[$winnerIdx];
    }

    public function openModal(): void
    {
        $this->isOpen = true;
        $this->candidates = [];
        $this->winner = null;
        $this->resetVoiceSearch();
    }

    public function closeModal(): void
    {
        $this->isOpen = false;
        $this->candidates = [];
        $this->winner = null;
        $this->isSpinning = false;
        $this->resetVoiceSearch();
    }

    public function setVoiceLocation(float $latitude, float $longitude): void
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
                'voiceLocation' => 'Koordinat lokasi tidak valid. Coba ambil lokasi kembali.',
            ]);
        }

        $this->voiceLatitude = $latitude;
        $this->voiceLongitude = $longitude;
        $this->voiceLocationAddress = '';
        $this->voiceSearchLocationLabel = 'Lokasi perangkat Anda';
        $this->voiceSearchError = null;
    }

    public function updatedVoiceLocationAddress(string $address): void
    {
        $this->voiceLatitude = null;
        $this->voiceLongitude = null;
        $this->voiceSearchLocationLabel = '';
    }

    public function searchNearbyByVoice(): void
    {
        $this->voiceSearchError = null;
        $this->voiceSearchSummary = null;
        $this->voiceSearchGroups = [];

        $validated = $this->validate([
            'voiceCommand' => ['required', 'string', 'min:3', 'max:500'],
            'voiceLocationAddress' => ['nullable', 'string', 'max:200'],
            'maxMenuPrice' => ['required', 'integer', 'min:0', 'max:1000000'],
            'voiceLatitude' => ['nullable', 'numeric', 'between:-90,90'],
            'voiceLongitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $searchService = app(CafeVoiceSearchService::class);
        $askedCafeName = $searchService->cafeNameFromAddressQuestion($validated['voiceCommand']);
        $streetSearch = $searchService->streetFromCommand($validated['voiceCommand'])
            ?? $searchService->streetFromCommand($validated['voiceLocationAddress'] ?? '');
        $locationAddress = filled($validated['voiceLocationAddress'] ?? null)
            ? trim($validated['voiceLocationAddress'])
            : $searchService->locationFromCommand($validated['voiceCommand']);
        if ($streetSearch !== null) {
            $locationAddress = null;
        }

        $latitude = $validated['voiceLatitude'];
        $longitude = $validated['voiceLongitude'];
        $requestedFeatures = $searchService->requestedFeatures($validated['voiceCommand']);
        $hasOrigin = $latitude !== null && $longitude !== null;
        $hasLocalIntent = $askedCafeName !== null
            || $streetSearch !== null
            || filled($locationAddress)
            || $requestedFeatures !== []
            || $hasOrigin;
        $isGeneralRecommendation = $requestedFeatures === []
            && ! $hasOrigin
            && $searchService->isGeneralRecommendationRequest($validated['voiceCommand']);

        if (
            ! $hasLocalIntent
            && filled(config('services.gemini.api_key'))
        ) {
            $intentRateLimitKey = 'voice-cafe-gemini-intent:'.hash('sha256', (string) request()->ip());
            if (! RateLimiter::tooManyAttempts($intentRateLimitKey, 10)) {
                RateLimiter::hit($intentRateLimitKey, 60);

                try {
                    $intent = app(GeminiCafeSearchIntentService::class)->parse(
                        $validated['voiceCommand'],
                        $searchService->availableFeatureOptions(),
                    );
                    if ($intent['intent'] === 'address' && $intent['cafe_name'] !== null) {
                        $askedCafeName = $intent['cafe_name'];
                    }
                    $requestedFeatures = $searchService->featuresForKeys($intent['features']);

                    if ($intent['location_type'] === 'street' && $intent['location'] !== null) {
                        $streetSearch = $searchService->streetFromCommand(
                            $intent['location']
                        ) ?? $intent['location'];
                        $locationAddress = null;
                    } elseif ($intent['location_type'] === 'city' && $intent['location'] !== null) {
                        $locationAddress = $intent['location'];
                    } elseif ($intent['location_type'] === 'current' && ! $hasOrigin) {
                        $this->voiceSearchError = 'Izinkan akses lokasi perangkat di browser untuk mencari kafe terdekat.';

                        return;
                    }

                    $isGeneralRecommendation = $isGeneralRecommendation
                        || $intent['intent'] === 'recommendation';
                } catch (RuntimeException|RequestException|ConnectionException|UnexpectedValueException $exception) {
                    report($exception);
                }
            }
        }

        if ($askedCafeName !== null) {
            $safeCafeName = str_replace(['%', '_'], ['\%', '\_'], $askedCafeName);
            $cafes = Cafe::query()
                ->where('status', 'published')
                ->where('name', 'like', "%{$safeCafeName}%")
                ->select(['id', 'name', 'slug', 'address', 'city_id', 'image_path', 'images'])
                ->with(['city:id,name'])
                ->orderByRaw('CASE WHEN LOWER(name) = ? THEN 0 WHEN LOWER(name) LIKE ? THEN 1 ELSE 2 END', [
                    mb_strtolower($askedCafeName),
                    mb_strtolower($askedCafeName).'%',
                ])
                ->orderBy('name')
                ->limit(8)
                ->get();

            $addressResults = $cafes->map(fn (Cafe $cafe): array => [
                'id' => $cafe->id,
                'name' => $cafe->name,
                'slug' => $cafe->slug,
                'city' => $cafe->city?->name ?? '',
                'address' => $cafe->address,
                'image' => $cafe->processed_images[0] ?? asset('wadahngopi.png'),
                'url' => route('cafes.show', $cafe->slug),
                'distance_km' => null,
                'minimum_menu_price' => null,
                'matched_facilities' => [],
                'missing_facilities' => [],
            ])->values()->all();

            $this->voiceSearchLocationLabel = '';
            $this->voiceSearchGroups = [[
                'key' => 'address',
                'title' => 'Alamat kafe',
                'description' => 'Alamat dari data kafe yang tersedia.',
                'count' => count($addressResults),
                'cafes' => $addressResults,
            ]];
            $this->voiceSearchSummary = count($addressResults) > 0
                ? (count($addressResults) === 1
                    ? (filled($addressResults[0]['address'])
                        ? "{$addressResults[0]['name']} beralamat di {$addressResults[0]['address']}."
                        : "Alamat {$addressResults[0]['name']} belum tercatat.")
                    : 'Saya menemukan '.count($addressResults).' kafe dengan nama yang cocok. Alamatnya ditampilkan di bawah.')
                : "Saya belum menemukan kafe bernama {$askedCafeName} di daftar kafe yang tersedia. Coba periksa ejaan namanya.";

            return;
        }

        if (filled($locationAddress) && $streetSearch === null) {
            $rateLimitKey = 'voice-cafe-geocoding:'.hash('sha256', (string) request()->ip());
            if (RateLimiter::tooManyAttempts($rateLimitKey, 10)) {
                $this->voiceSearchError = 'Terlalu banyak pencarian alamat. Tunggu sebentar lalu coba lagi.';

                return;
            }
            RateLimiter::hit($rateLimitKey, 60);

            try {
                $location = app(OpenStreetMapGeocodingService::class)
                    ->geocode($locationAddress);
            } catch (RuntimeException $exception) {
                $this->voiceSearchError = $exception->getMessage();

                return;
            }

            $latitude = $location['latitude'];
            $longitude = $location['longitude'];
            $this->voiceSearchLocationLabel = $location['formatted_address'];
        } elseif (($latitude === null) !== ($longitude === null)) {
            $this->voiceSearchError = 'Lokasi GPS tidak lengkap. Ambil lokasi kembali atau kosongkan lokasi awal.';

            return;
        }

        $hasOrigin = $latitude !== null && $longitude !== null;
        $hasStreetLocation = $streetSearch !== null;
        $isGeneralRecommendation = $isGeneralRecommendation
            || ($requestedFeatures === []
                && ! $hasOrigin
                && ! $hasStreetLocation
                && $searchService->isGeneralRecommendationRequest($validated['voiceCommand']));
        if ($requestedFeatures === [] && ! $hasOrigin && ! $hasStreetLocation && ! $isGeneralRecommendation) {
            $this->voiceSearchError = 'Ceritakan nama kafe, lokasi, fasilitas, atau suasana yang kamu cari.';

            return;
        }

        $maxPrice = $searchService->budgetFromCommand(
            $validated['voiceCommand'],
            (int) $validated['maxMenuPrice']
        );
        $this->maxMenuPrice = $maxPrice;
        $streetCafeIds = $hasStreetLocation
            ? $searchService->cafeIdsOnStreet($streetSearch)
            : [];
        if ($hasStreetLocation) {
            $this->voiceSearchLocationLabel = '';
        }

        $query = Cafe::query()
            ->where('status', 'published')
            ->select([
                'id',
                'name',
                'slug',
                'city_id',
                'address',
                'latitude',
                'longitude',
                'has_wifi',
                'is_24_hours',
                'description',
                'image_path',
                'images',
            ])
            ->with(['facilities:id,cafe_id,name', 'city:id,name'])
            ->withMin([
                'menuItems as minimum_menu_price' => fn ($menuQuery) => $menuQuery->where('is_active', true),
            ], 'price');

        if ($maxPrice > 0) {
            $query->whereHas('menuItems', fn ($menuQuery) => $menuQuery
                ->where('is_active', true)
                ->where('price', '<=', $maxPrice));
        }

        if ($hasOrigin) {
            $cafes = app(CafeSearchService::class)
                ->scopeNearest($query, (float) $latitude, (float) $longitude, 20)
                ->limit(60)
                ->get();
        } elseif ($hasStreetLocation) {
            $cafes = $query->whereKey($streetCafeIds)->orderBy('name')->get();
        } else {
            $cafes = $query->orderBy('name')->get();
        }

        $grouped = [
            'complete' => [],
            'partial' => [],
            'unrecorded' => [],
        ];

        foreach ($cafes as $cafe) {
            $matches = $searchService->matchFeatures($cafe, $requestedFeatures);
            $bucket = $requestedFeatures === []
                ? 'complete'
                : match (count($matches['matched'])) {
                    count($requestedFeatures) => 'complete',
                    0 => 'unrecorded',
                    default => 'partial',
                };
            $image = $cafe->processed_images[0] ?? asset('wadahngopi.png');
            $grouped[$bucket][] = [
                'id' => $cafe->id,
                'name' => $cafe->name,
                'slug' => $cafe->slug,
                'city' => $cafe->city?->name ?? '',
                'address' => $cafe->address,
                'address_match' => $hasStreetLocation,
                'image' => $image,
                'url' => route('cafes.show', $cafe->slug),
                'distance_km' => $hasOrigin ? round((float) $cafe->distance, 1) : null,
                'minimum_menu_price' => $cafe->minimum_menu_price !== null
                    ? (int) round((float) $cafe->minimum_menu_price)
                    : null,
                'matched_facilities' => $matches['matched'],
                'missing_facilities' => $matches['missing'],
            ];
        }

        $groupDefinitions = [
            'complete' => [
                'title' => $requestedFeatures === []
                    ? ($hasOrigin
                        ? 'Kafe di sekitar lokasi'
                        : ($hasStreetLocation
                            ? 'Kafe di Jalan '.ucwords($streetSearch)
                            : 'Rekomendasi kafe'))
                    : 'Semua kriteria cocok',
                'description' => $requestedFeatures === []
                    ? ($hasOrigin
                        ? 'Pilihan kafe dalam radius 20 km, diurutkan dari lokasi yang paling dekat.'
                        : ($hasStreetLocation
                            ? 'Kafe terdaftar yang alamatnya cocok dengan jalan yang kamu sebutkan.'
                            : 'Beberapa pilihan kafe untuk kamu coba.'))
                    : ($hasOrigin
                        ? 'Kafe ini cocok dengan semua kriteria yang disebut. Diurutkan dari yang terdekat.'
                        : ($hasStreetLocation
                            ? 'Kafe di jalan yang disebut, dikelompokkan berdasarkan kecocokan kriteria.'
                            : 'Kafe ini cocok dengan semua kriteria yang disebut. Lokasi awal tidak diperlukan.')),
            ],
            'partial' => [
                'title' => 'Sebagian kriteria cocok',
                'description' => $hasOrigin
                    ? 'Kafe terdekat yang cocok sebagian. Kriteria yang belum tercatat ditampilkan.'
                    : 'Kafe yang cocok sebagian. Kriteria yang belum tercatat ditampilkan.',
            ],
            'unrecorded' => [
                'title' => 'Kriteria belum tercatat',
                'description' => 'Data kafe ini belum mencatat kriteria yang kamu minta.',
            ],
        ];

        foreach ($groupDefinitions as $key => $definition) {
            $cafesInGroup = $grouped[$key];
            $this->voiceSearchGroups[] = [
                'key' => $key,
                ...$definition,
                'count' => count($cafesInGroup),
                'cafes' => array_slice($cafesInGroup, 0, 8),
            ];
        }

        $total = $cafes->count();
        $budgetSummary = $maxPrice > 0
            ? 'menu aktif maksimal Rp'.number_format($maxPrice, 0, ',', '.')
            : 'tanpa batas harga';
        $locationSummary = $hasOrigin
            ? 'dalam radius 20 km, diurutkan berdasarkan jarak'
            : ($hasStreetLocation
                ? 'di Jalan '.ucwords($streetSearch)
                : ($isGeneralRecommendation
                    ? 'dari berbagai lokasi'
                    : 'di semua lokasi, diurutkan berdasarkan nama'));
        $resultSummary = $requestedFeatures !== []
            ? 'Hasil dikelompokkan berdasarkan kecocokan kriteria.'
            : ($hasOrigin
                ? 'Hasil hanya berdasarkan lokasi.'
                : ($hasStreetLocation
                    ? 'Hasil dicocokkan dengan alamat jalan yang tercatat.'
                    : 'Pilihan umum karena belum ada kriteria khusus.'));
        $this->voiceSearchSummary = $total > 0
            ? "{$total} kafe {$locationSummary}, {$budgetSummary}. {$resultSummary}"
            : ($hasOrigin
                ? ($requestedFeatures === []
                    ? "Belum ada kafe di sekitar lokasi tersebut dengan menu {$budgetSummary}."
                    : "Belum ada kafe dengan menu {$budgetSummary} dan data lokasi dalam radius 20 km.")
                : ($hasStreetLocation
                    ? "Belum ada kafe terdaftar dengan alamat yang cocok di Jalan {$streetSearch}."
                    : ($isGeneralRecommendation
                        ? 'Belum ada kafe yang terdaftar untuk direkomendasikan.'
                        : "Belum ada kafe dengan menu {$budgetSummary} yang sesuai di semua lokasi.")));
    }

    private function resetVoiceSearch(): void
    {
        $this->voiceCommand = '';
        $this->voiceLocationAddress = '';
        $this->maxMenuPrice = 0;
        $this->voiceLatitude = null;
        $this->voiceLongitude = null;
        $this->voiceSearchLocationLabel = '';
        $this->voiceSearchError = null;
        $this->voiceSearchSummary = null;
        $this->voiceSearchGroups = [];
    }

    public function render()
    {
        return view('livewire.cafe-roulette');
    }
}
