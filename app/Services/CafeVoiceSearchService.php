<?php

namespace App\Services;

use App\Models\Cafe;
use App\Models\Facility;
use Illuminate\Support\Str;

class CafeVoiceSearchService
{
    /**
     * @var array<string, array{label: string, aliases: list<string>}>
     */
    private const FEATURE_CATALOG = [
        'wifi' => [
            'label' => 'Wi-Fi',
            'aliases' => ['wifi', 'wi fi', 'wfc friendly', 'internet'],
        ],
        'mushola' => [
            'label' => 'Mushola',
            'aliases' => ['mushola', 'musholla', 'musala', 'musalla', 'tempat sholat', 'tempat salat', 'prayer room'],
        ],
        'parking' => [
            'label' => 'Parkir',
            'aliases' => ['parkir', 'parking'],
        ],
        'ac' => [
            'label' => 'AC',
            'aliases' => ['ac', 'ber ac', 'air conditioner', 'pendingin ruangan'],
        ],
        'cozy' => [
            'label' => 'Suasana cozy/nyaman',
            'aliases' => [
                'cozy',
                'cosy',
                'nyaman',
                'comfortable',
                'comfort',
                'suasana nyaman',
                'suasana cozy',
                'santai',
                'suasana santai',
                'tenang',
                'suasana tenang',
                'enak buat nongkrong',
                'enak untuk nongkrong',
            ],
        ],
        'outdoor' => [
            'label' => 'Area outdoor',
            'aliases' => ['outdoor', 'outdoor seating', 'tempat duduk luar'],
        ],
        'socket' => [
            'label' => 'Colokan listrik',
            'aliases' => ['colokan', 'stop kontak', 'socket', 'electric socket'],
        ],
        'open_24_hours' => [
            'label' => 'Buka 24 jam',
            'aliases' => ['24 jam', 'dua puluh empat jam', '24/7', 'nonstop', 'non stop', 'sepanjang hari', 'buka terus', 'siang malam'],
        ],
        'smoking_area' => [
            'label' => 'Smoking area',
            'aliases' => ['smoking area', 'area merokok'],
        ],
        'live_music' => [
            'label' => 'Live music',
            'aliases' => ['live music', 'musik langsung'],
        ],
        'pet_friendly' => [
            'label' => 'Pet friendly',
            'aliases' => ['pet friendly', 'boleh bawa hewan', 'ramah hewan'],
        ],
    ];

    /**
     * @return list<array{key: string, label: string, aliases: list<string>}>
     */
    public function requestedFeatures(string $command): array
    {
        $normalizedCommand = $this->normalize($command);
        $features = [];

        foreach (self::FEATURE_CATALOG as $key => $feature) {
            $aliases = array_map(fn (string $alias): string => $this->normalize($alias), $feature['aliases']);
            if ($this->containsRequestedAlias($normalizedCommand, $aliases)) {
                $features[] = ['key' => $key, ...$feature];
            }
        }

        $knownAliases = collect(self::FEATURE_CATALOG)
            ->flatMap(fn (array $feature): array => array_map(
                fn (string $alias): string => $this->normalize($alias),
                $feature['aliases']
            ))
            ->unique()
            ->all();

        foreach (Facility::query()->select('name')->distinct()->pluck('name') as $facilityName) {
            $normalizedName = $this->normalize((string) $facilityName);
            if ($normalizedName === '' || in_array($normalizedName, $knownAliases, true)) {
                continue;
            }

            if ($this->containsRequestedAlias($normalizedCommand, [$normalizedName])) {
                $features[] = [
                    'key' => 'custom_'.sha1($normalizedName),
                    'label' => (string) $facilityName,
                    'aliases' => [$normalizedName],
                ];
            }
        }

        return collect($features)
            ->unique('key')
            ->values()
            ->all();
    }

    /**
     * @return list<array{key: string, label: string, aliases: list<string>}>
     */
    public function availableFeatureOptions(): array
    {
        $options = [];
        $knownAliases = [];

        foreach (self::FEATURE_CATALOG as $key => $feature) {
            $options[] = ['key' => $key, ...$feature];
            array_push($knownAliases, ...array_map(
                fn (string $alias): string => $this->normalize($alias),
                $feature['aliases']
            ));
        }

        foreach (Facility::query()->select('name')->distinct()->orderBy('name')->limit(100)->pluck('name') as $facilityName) {
            $normalizedName = $this->normalize((string) $facilityName);
            if ($normalizedName === '' || in_array($normalizedName, $knownAliases, true)) {
                continue;
            }

            $options[] = [
                'key' => 'custom_'.sha1($normalizedName),
                'label' => (string) $facilityName,
                'aliases' => [$normalizedName],
            ];
        }

        return $options;
    }

    /**
     * @param  list<string>  $keys
     * @return list<array{key: string, label: string, aliases: list<string>}>
     */
    public function featuresForKeys(array $keys): array
    {
        $options = collect($this->availableFeatureOptions())->keyBy('key');
        $requestedKeys = collect($keys)
            ->filter(fn (mixed $key): bool => is_string($key))
            ->unique()
            ->values();
        $missingCustomKeys = $requestedKeys
            ->filter(fn (string $key): bool => str_starts_with($key, 'custom_') && ! $options->has($key))
            ->all();

        if ($missingCustomKeys !== []) {
            foreach (Facility::query()->select('name')->distinct()->orderBy('name')->pluck('name') as $facilityName) {
                $normalizedName = $this->normalize((string) $facilityName);
                $key = 'custom_'.sha1($normalizedName);

                if (! in_array($key, $missingCustomKeys, true)) {
                    continue;
                }

                $options->put($key, [
                    'key' => $key,
                    'label' => (string) $facilityName,
                    'aliases' => [$normalizedName],
                ]);
            }
        }

        return $requestedKeys
            ->map(fn (string $key): ?array => $options->get($key))
            ->filter()
            ->values()
            ->all();
    }

    public function cafeNameFromAddressQuestion(string $command): ?string
    {
        $name = trim($command, " \t\n\r\0\x0B,.;!?");
        if (! preg_match(
            '/\b(?:alamat(?:nya)?(?:\s+(?:di\s+)?(?:mana|apa))?|jalannya|jalan\s+(?:mana|apa)|di\s+mana|dimana|ke\s+mana|kemana|dekat\s+mana|letak(?:nya)?|posisi(?:nya)?|lokasinya(?:\s+(?:di\s+)?(?:mana|dimana|apa))?|lokasi\s+(?:di\s+)?(?:mana|dimana|apa)|arah(?:nya)?)\b/iu',
            $name
        )) {
            return null;
        }

        $name = preg_replace(
            '/^(?:(?:halo|permisi|tolong|(?:boleh|bisa)\s+(?:tanya|tahu|tau)|(?:(?:saya|aku)\s+)?mau\s+tanya|(?:(?:saya|aku)\s+)?(?:mau|ingin)\s+(?:tahu|tau))\s+)+/iu',
            '',
            $name
        ) ?? $name;
        $name = preg_replace('/^(?:dong|ya|sih|kak)\s+/iu', '', $name) ?? $name;
        $name = preg_replace(
            '/^(?:(?:di\s+mana|dimana)\s+)?(?:alamat|lokasi|letak|posisi)(?:nya)?\s*(?:(?:dari|untuk)\s*)?/iu',
            '',
            $name
        ) ?? $name;
        $name = preg_replace('/^(?:di\s+mana|dimana|ke\s+mana|kemana|jalan\s+(?:mana|apa)|jalannya)\s+/iu', '', $name) ?? $name;
        $name = preg_replace('/^(?:kafe|cafe|kedai)\s+/iu', '', $name) ?? $name;
        $name = preg_replace(
            '/\s+(?:(?:itu|ini|nya)\s+)?(?:ada\s+)?(?:di\s+)?(?:jalannya(?:\s+(?:(?:di\s+)?(?:mana|apa)|dimana))?|jalan\s+(?:mana|apa)|alamat(?:nya)?(?:\s+(?:di\s+)?(?:mana|apa))?|lokasi(?:nya)?(?:\s+(?:di\s+)?(?:mana|dimana|apa))?|posisi(?:nya)?(?:\s+(?:di\s+)?(?:mana|dimana))?|letak(?:nya)?(?:\s+(?:di\s+)?(?:mana|dimana))?|arah(?:nya)?(?:\s+(?:di\s+)?(?:mana|apa))?|dekat\s+mana|(?:di|ke)\s+mana|dimana|kemana)(?:\s+(?:lokasinya|alamatnya|posisinya))?(?:\s+(?:ya|dong|sih|kak))?\s*$/iu',
            '',
            $name
        ) ?? $name;
        $name = trim($name, " \t\n\r\0\x0B,.;!?");
        $normalizedName = $this->normalize($name);

        if (in_array($normalizedName, ['', 'alamat', 'jalan', 'lokasi', 'letak', 'kafe', 'cafe', 'kedai'], true)) {
            return null;
        }

        return $name;
    }

    public function cafeNameFromCommand(string $command): ?string
    {
        $normalizedCommand = $this->normalize($command);
        if ($normalizedCommand === '') {
            return null;
        }

        $addressQuestionName = $this->cafeNameFromAddressQuestion($command);
        $normalizedAddressQuestionName = $addressQuestionName === null
            ? null
            : $this->normalize($addressQuestionName);
        $cafeNames = Cafe::query()
            ->where('status', 'published')
            ->pluck('name')
            ->map(fn (string $name): array => [
                'name' => $name,
                'normalized' => $this->normalize($name),
            ])
            ->filter(fn (array $cafe): bool => $cafe['normalized'] !== '')
            ->filter(function (array $cafe) use ($normalizedCommand, $normalizedAddressQuestionName): bool {
                if ($normalizedAddressQuestionName !== null && $cafe['normalized'] === $normalizedAddressQuestionName) {
                    return true;
                }

                if (! preg_match(
                    '/(?:^|\s)'.preg_quote($cafe['normalized'], '/').'(?:\s|$)/u',
                    $normalizedCommand
                )) {
                    return false;
                }

                $hasMultipleWords = str_contains($cafe['normalized'], ' ');
                $hasCafeNamePrefix = preg_match(
                    '/(?:^|\s)(?:kafe|cafe|kedai)\s+'.preg_quote($cafe['normalized'], '/').'(?:\s|$)/u',
                    $normalizedCommand
                ) === 1;

                return $hasMultipleWords || $hasCafeNamePrefix || $normalizedCommand === $cafe['normalized'];
            })
            ->sortByDesc(fn (array $cafe): int => strlen($cafe['normalized']))
            ->first();

        return $cafeNames['name'] ?? null;
    }

    public function streetFromCommand(string $command): ?string
    {
        if (! preg_match(
            '/\b(?:jalan|jl\.?|jln\.?)\s+(.+?)(?=\s+(?:yang|dengan|dan|serta|sambil|buka|ada|punya|wifi|wi[\s-]*fi|internet|mushola|musholla|musala|musalla|parkir|parking|harga|budget|nggak|enggak|gak|ga|tidak)\b|[,.;!?]|$)/iu',
            $command,
            $matches
        )) {
            return null;
        }

        $street = trim($matches[1]);
        $street = preg_replace('/\s+(?:saja|aja|dong|ya|sih|kak|please)$/iu', '', $street) ?? $street;
        $street = trim($street, " \t\n\r\0\x0B,.;!?");
        $tokens = array_values(array_filter(
            explode(' ', $this->normalize($street)),
            fn (string $token): bool => strlen($token) >= 3
                && ! in_array($token, ['kafe', 'cafe', 'kedai', 'jalan', 'jln', 'apakah', 'ada', 'saya', 'mau', 'cari'], true)
        ));

        return $tokens === [] ? null : $street;
    }

    /**
     * @return list<int>
     */
    public function cafeIdsOnStreet(string $street): array
    {
        $ignoredTokens = ['kafe', 'cafe', 'kedai', 'jalan', 'jln', 'apakah', 'ada', 'saya', 'mau', 'cari', 'atau'];
        $streetAlternatives = preg_split('/\s+(?:atau|maupun)\s+/iu', $street) ?: [$street];
        $alternativeTokens = array_values(array_filter(array_map(
            fn (string $alternative): array => array_values(array_unique(array_filter(
                explode(' ', $this->normalize($alternative)),
                fn (string $token): bool => strlen($token) >= 3 && ! in_array($token, $ignoredTokens, true)
            ))),
            $streetAlternatives
        )));
        $allTokens = array_values(array_unique(array_merge(...$alternativeTokens)));
        if ($allTokens === []) {
            return [];
        }

        $candidates = Cafe::query()
            ->where('status', 'published')
            ->whereNotNull('address')
            ->where(function ($query) use ($allTokens): void {
                foreach ($allTokens as $token) {
                    $escapedToken = addcslashes($token, '\\%_');
                    $query->orWhere('address', 'like', "%{$escapedToken}%");
                }
            })
            ->get(['id', 'address']);

        $matches = [];
        foreach ($candidates as $cafe) {
            $addressTokens = explode(' ', $this->normalize((string) $cafe->address));
            $bestMatchRatio = 0;
            foreach ($alternativeTokens as $tokens) {
                if ($tokens === [] || ! $this->matchesAddressToken($tokens[0], $addressTokens)) {
                    continue;
                }

                $matchedTokens = array_filter(
                    $tokens,
                    fn (string $token): bool => $this->matchesAddressToken($token, $addressTokens)
                );
                $bestMatchRatio = max($bestMatchRatio, count($matchedTokens) / count($tokens));
            }

            if ($bestMatchRatio >= 0.5) {
                $matches[] = [
                    'id' => (int) $cafe->id,
                    'ratio' => $bestMatchRatio,
                ];
            }
        }

        usort($matches, fn (array $left, array $right): int => $right['ratio'] <=> $left['ratio']);

        return array_column($matches, 'id');
    }

    public function isGeneralRecommendationRequest(string $command): bool
    {
        return preg_match(
            '/\b(?:rekomendasi(?:kan)?|rekomen(?:dasi)?|saran(?:kan)?|pilihkan|pilih(?:kan)?|cari(?:kan)?|mau\s+ngopi|tempat\s+(?:ngopi|nongkrong)|ngopi|nongkrong|kafe|cafe|kedai|coffee|kopi)\b/iu',
            $command
        ) === 1;
    }

    public function locationFromCommand(string $command): ?string
    {
        if (preg_match(
            '/\b(?:(?:lokasi|posisi)\s+(?:saya|aku)(?:\s+(?:saat\s+ini|sekarang))?|(?:lokasi|posisi)\s+(?:saat\s+ini|sekarang)|(?:dekat|sekitar)(?:\s+(?:dengan|sama))?\s+(?:lokasi\s+)?(?:saya|aku|sini)|di\s+sekitar\s+(?:saya|lokasi\s+saya|sini)|terdekat(?:\s+(?:dari|dengan)\s+(?:saya|aku))?)\b/iu',
            $command
        )) {
            return null;
        }

        $stopWords = '(?:yang|dengan|dan|serta|sambil|untuk|mau|ingin|cari|carikan|tolong|fasilitas|harga|budget|buka|ada|punya|aja|saja|ya|dong|wifi|wi[\s-]*fi|internet|mushola|musholla|musala|musalla|parkir|parking|outdoor|colokan|stop\s+kontak|24\s+jam|dua\s+puluh\s+empat\s+jam)';
        $locationPattern = '/(?:^|\s)(?:di\s+(?:sekitar|dekat(?:\s+dengan)?)|dekat(?:\s+dengan)?|dari|ke|sekitar|di)\s+(.+?)(?=\s+'.$stopWords.'(?:\b|$)|[,.;!?]|$)/iu';
        $hasLocationPhrase = preg_match($locationPattern, trim($command), $matches) === 1;

        if ($hasLocationPhrase) {
            $location = $matches[1];
        } else {
            $location = trim($command);
            $location = preg_replace('/^(?:lokasi|di|ke)\s+/iu', '', $location) ?? $location;
            $location = preg_replace('/\s+(?:aja|saja|ya|dong|please)$/iu', '', $location) ?? $location;
            $normalizedLocation = $this->normalize($location);

            if (preg_match(
                '/(?:^|\s)(?:cari|carikan|tolong|mau|ingin|kafe|cafe|kedai|coffee|kopi|wifi|wi\s+fi|internet|mushola|musholla|musala|musalla|parkir|parking|outdoor|colokan|stop\s+kontak|24\s+jam|harga|budget|buka)(?:\s|$)/',
                $normalizedLocation
            )) {
                return null;
            }
        }

        $location = trim($location, " \t\n\r\0\x0B,.;!?");
        $location = preg_replace(
            '/^(?:(?:kota|kabupaten|kab|kecamatan|kec|daerah|wilayah|provinsi|area)\s+)+/iu',
            '',
            $location
        ) ?? $location;
        $location = trim($location);
        $normalizedLocation = $this->normalize($location);
        $knownFeatureAliases = collect(self::FEATURE_CATALOG)
            ->flatMap(fn (array $feature): array => array_map(
                fn (string $alias): string => $this->normalize($alias),
                $feature['aliases']
            ))
            ->all();

        if (
            $location === ''
            || in_array($normalizedLocation, ['area', 'kafe', 'cafe', 'kedai', 'saya', 'sini', 'sana', ...$knownFeatureAliases], true)
        ) {
            return null;
        }

        return $location;
    }

    /**
     * @param  list<array{key: string, label: string, aliases: list<string>}>  $requestedFeatures
     * @return array{matched: list<string>, missing: list<string>}
     */
    public function matchFeatures(Cafe $cafe, array $requestedFeatures): array
    {
        $recordedFacilities = $cafe->facilities
            ->pluck('name')
            ->map(fn (string $name): string => $this->normalize($name))
            ->all();
        $description = $this->normalize((string) $cafe->description);
        $matched = [];
        $missing = [];

        foreach ($requestedFeatures as $feature) {
            $isRecorded = match ($feature['key']) {
                'wifi' => (bool) $cafe->has_wifi,
                'open_24_hours' => (bool) $cafe->is_24_hours,
                default => false,
            };

            foreach ($feature['aliases'] as $alias) {
                $normalizedAlias = $this->normalize($alias);
                if ($feature['key'] === 'cozy' && $this->containsRequestedAlias($description, [$normalizedAlias])) {
                    $isRecorded = true;
                    break;
                }

                foreach ($recordedFacilities as $facility) {
                    if ($this->containsRequestedAlias($facility, [$normalizedAlias])) {
                        $isRecorded = true;
                        break 2;
                    }
                }
            }

            if ($isRecorded) {
                $matched[] = $feature['label'];
            } else {
                $missing[] = $feature['label'];
            }
        }

        return ['matched' => $matched, 'missing' => $missing];
    }

    public function budgetFromCommand(string $command, int $fallback): int
    {
        if (! preg_match(
            '/(?:(?:harga|budget)\s*(?:(?:maksimal|maksimum|dibawah|di\s+bawah|kurang\s+dari)\s*)?|(?:maksimal|maksimum|dibawah|di\s+bawah|kurang\s+dari|rp)\s*)(?:rp\s*)?(\d{1,3}(?:[.,]\d{3})+|\d{1,6})\s*(ribu|rb|k|rupiah)?\b/i',
            $command,
            $matches
        )) {
            return $fallback;
        }

        $amount = (int) str_replace([',', '.'], '', $matches[1]);
        if (in_array(strtolower($matches[2] ?? ''), ['ribu', 'rb', 'k'], true)) {
            $amount *= 1000;
        }

        return min(max(0, $amount), 1_000_000);
    }

    private function containsRequestedAlias(string $normalizedCommand, array $aliases): bool
    {
        foreach ($aliases as $alias) {
            if ($alias === '') {
                continue;
            }

            $escapedAlias = preg_quote($alias, '/');
            $featurePhrase = $escapedAlias.'(?:\s*nya)?';
            if (! preg_match('/(?:^|\s)'.$featurePhrase.'(?:\s|$)/', $normalizedCommand)) {
                continue;
            }

            if (preg_match('/(?:^|\s)(?:tidak(?:\s+(?:ada|punya))?|tanpa|nggak|enggak|gak|ga)(?:\s+(?:perlu|butuh))?\s+'.$featurePhrase.'(?:\s|$)/', $normalizedCommand)) {
                continue;
            }

            return true;
        }

        return false;
    }

    private function normalize(string $value): string
    {
        $ascii = Str::ascii(mb_strtolower($value));

        return trim(preg_replace('/[^a-z0-9]+/', ' ', $ascii) ?? '');
    }

    /**
     * @param  list<string>  $addressTokens
     */
    private function matchesAddressToken(string $token, array $addressTokens): bool
    {
        foreach ($addressTokens as $addressToken) {
            if ($token === $addressToken) {
                return true;
            }

            $maximumDistance = min(strlen($token), strlen($addressToken)) >= 4
                && max(strlen($token), strlen($addressToken)) >= 6
                ? 2
                : 1;
            if (
                strlen($token) >= 4
                && abs(strlen($token) - strlen($addressToken)) <= $maximumDistance
                && levenshtein($token, $addressToken) <= $maximumDistance
            ) {
                return true;
            }
        }

        return false;
    }
}
