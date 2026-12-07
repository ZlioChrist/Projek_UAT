<?php

namespace App\Services;

use Illuminate\Support\Str;

class CafeMapAnalysisService
{
    private const MINIMUM_CONFIDENCE = 0.5;

    /**
     * @param  list<array<string, mixed>>  $cafes
     * @return array<string, mixed>
     */
    public function analyze(array $cafes, array $context = []): array
    {
        $cafeCount = count($cafes);
        $transactions = [];
        $featureCounts = [];
        $streetCounts = [];
        $cafesWithStreet = 0;
        $cafesWithFeatureData = 0;

        foreach ($cafes as $cafe) {
            $features = collect($cafe['analysis_features'] ?? [])
                ->filter(fn (mixed $feature): bool => is_string($feature) && trim($feature) !== '')
                ->map(fn (string $feature): string => $this->canonicalFeature($feature))
                ->unique(fn (string $feature): string => mb_strtolower($feature))
                ->values()
                ->all();
            $transactions[] = $features;
            if ($features !== []) {
                $cafesWithFeatureData++;
            }

            foreach ($features as $feature) {
                $featureCounts[$feature] = ($featureCounts[$feature] ?? 0) + 1;
            }

            $street = $cafe['street'] ?? null;
            if (is_string($street) && trim($street) !== '') {
                $cafesWithStreet++;
                $streetKey = Str::lower(trim($street));
                $streetCounts[$streetKey] ??= ['name' => $street, 'count' => 0, 'cafes' => []];
                $streetCounts[$streetKey]['count']++;
                $streetCounts[$streetKey]['cafes'][] = $cafe['name'];
            }
        }

        arsort($featureCounts);
        usort($streetCounts, static fn (array $left, array $right): int => (
            $right['count'] <=> $left['count']
        ) ?: strcasecmp($left['name'], $right['name']));

        $minimumSupportCount = $cafeCount === 0
            ? 0
            : min($cafeCount, max(2, (int) ceil($cafeCount * 0.1)));
        $association = $this->associationRules($transactions, $featureCounts, $minimumSupportCount);
        $topStreet = $streetCounts[0] ?? null;
        $topFeature = array_key_first($featureCounts);
        $context = array_merge([
            'request' => '',
            'criteria' => [],
            'request_recognized' => true,
            'filtered' => false,
            'result_count' => $cafeCount,
            'available_cafe_count' => $cafeCount,
            'used_comparison_data' => false,
            'location_only' => false,
            'user_location_set' => false,
        ], $context);

        return [
            'cafe_count' => $cafeCount,
            'cafes_with_street' => $cafesWithStreet,
            'cafes_without_street' => $cafeCount - $cafesWithStreet,
            'street_group_count' => count($streetCounts),
            'cafes_with_feature_data' => $cafesWithFeatureData,
            'cafes_without_feature_data' => $cafeCount - $cafesWithFeatureData,
            'feature_data_coverage_percentage' => $this->percentage($cafesWithFeatureData, $cafeCount),
            'street_data_coverage_percentage' => $this->percentage($cafesWithStreet, $cafeCount),
            'top_street' => $topStreet === null ? null : [
                ...$topStreet,
                'percentage' => $this->percentage($topStreet['count'], $cafeCount),
            ],
            'streets' => array_slice($streetCounts, 0, 12),
            'top_features' => collect($featureCounts)
                ->take(5)
                ->map(fn (int $count, string $name): array => [
                    'name' => $name,
                    'count' => $count,
                    'percentage' => $this->percentage($count, $cafeCount),
                ])
                ->values()
                ->all(),
            'rules' => $association['rules'],
            'frequent_pair_count' => $association['frequent_pair_count'],
            'apriori_status' => $this->aprioriStatus(
                $cafeCount,
                count($featureCounts),
                $association['candidate_pair_count'],
                $association['frequent_pair_count'],
                $association['rules'],
                $minimumSupportCount,
            ),
            'minimum_support_count' => $minimumSupportCount,
            'minimum_support_percentage' => $this->percentage($minimumSupportCount, $cafeCount),
            'minimum_confidence_percentage' => self::MINIMUM_CONFIDENCE * 100,
            'request_analysis' => $this->requestAnalysis($cafes, $context),
            'recommendations' => $this->recommendations($context),
            'insights' => $this->insights(
                $cafeCount,
                $cafesWithStreet,
                $topStreet,
                $topFeature,
                $featureCounts[$topFeature] ?? 0,
                $association['rules'],
            ),
        ];
    }

    /**
     * @param  list<list<string>>  $transactions
     * @param  array<string, int>  $featureCounts
     * @return array{rules: list<array<string, mixed>>, candidate_pair_count: int, frequent_pair_count: int}
     */
    private function associationRules(array $transactions, array $featureCounts, int $minimumSupportCount): array
    {
        $cafeCount = count($transactions);
        if ($cafeCount === 0 || $minimumSupportCount === 0) {
            return ['rules' => [], 'candidate_pair_count' => 0, 'frequent_pair_count' => 0];
        }

        $pairCounts = [];
        foreach ($transactions as $features) {
            sort($features);
            foreach ($features as $index => $antecedent) {
                foreach (array_slice($features, $index + 1) as $consequent) {
                    $key = $antecedent."\0".$consequent;
                    $pairCounts[$key] = ($pairCounts[$key] ?? 0) + 1;
                }
            }
        }

        $rules = [];
        $frequentPairCount = 0;
        foreach ($pairCounts as $pair => $count) {
            if ($count < $minimumSupportCount) {
                continue;
            }
            $frequentPairCount++;

            [$first, $second] = explode("\0", $pair, 2);
            foreach ([[$first, $second], [$second, $first]] as [$antecedent, $consequent]) {
                $confidence = $count / $featureCounts[$antecedent];
                $lift = $confidence / ($featureCounts[$consequent] / $cafeCount);
                if ($confidence < self::MINIMUM_CONFIDENCE || $lift <= 1) {
                    continue;
                }

                $rules[] = [
                    'antecedent' => $antecedent,
                    'consequent' => $consequent,
                    'count' => $count,
                    'support' => $this->percentage($count, $cafeCount),
                    'confidence' => $this->percentage($count, $featureCounts[$antecedent]),
                    'lift' => round($lift, 2),
                ];
            }
        }

        usort($rules, static fn (array $left, array $right): int => (
            $right['lift'] <=> $left['lift']
        ) ?: ($right['support'] <=> $left['support'])
            ?: strcasecmp($left['antecedent'], $right['antecedent']));

        return [
            'rules' => array_slice($rules, 0, 3),
            'candidate_pair_count' => count($pairCounts),
            'frequent_pair_count' => $frequentPairCount,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $cafes
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function requestAnalysis(array $cafes, array $context): array
    {
        $resultCount = max(0, (int) $context['result_count']);
        $availableCafeCount = max(0, (int) $context['available_cafe_count']);
        $matchingCafes = $context['matching_cafes'] ?? $cafes;
        $fullyMatchingCount = collect($matchingCafes)
            ->filter(fn (array $cafe): bool => ($cafe['match_score'] ?? null) === 100)
            ->count();
        $partiallyMatchingCount = collect($matchingCafes)
            ->filter(fn (array $cafe): bool => is_int($cafe['match_score'] ?? null)
                && $cafe['match_score'] > 0
                && $cafe['match_score'] < 100)
            ->count();

        if (! $context['filtered']) {
            $summary = 'Anda belum memilih yang dicari. Pilih fasilitas, nama kafe, atau jalan.';
        } elseif ($context['location_only']) {
            $summary = sprintf(
                'Jarak dihitung dari titik Anda ke titik kafe untuk %d kafe. Ini bukan jarak jalan.',
                $availableCafeCount,
            );
        } elseif (! $context['request_recognized']) {
            $summary = sprintf(
                'Saya belum mengerti "%s". Tidak ada kafe yang cocok. Ringkasan memakai semua %d kafe di peta.',
                $context['request'],
                $availableCafeCount,
            );
        } elseif ($resultCount === 0 && $context['used_comparison_data']) {
            $summary = sprintf(
                'Tidak ada kafe yang cocok dengan "%s". Ringkasan memakai semua %d kafe sebagai pembanding. Angka ini bukan hasil cocok.',
                $context['request'] !== '' ? $context['request'] : implode(', ', $context['criteria']),
                $availableCafeCount,
            );
        } elseif ($resultCount === 0) {
            $summary = 'Tidak ada kafe yang cocok. Belum ada data untuk menyarankan pilihan.';
        } else {
            $summary = sprintf(
                '%d dari %d kafe cocok (%.1f%%). Rincian memakai kafe tersebut.',
                $resultCount,
                $availableCafeCount,
                $this->percentage($resultCount, $availableCafeCount),
            );
        }

        return [
            'request' => $context['request'],
            'criteria' => $context['criteria'],
            'filtered' => (bool) $context['filtered'],
            'recognized' => (bool) $context['request_recognized'],
            'result_count' => $resultCount,
            'available_cafe_count' => $availableCafeCount,
            'result_percentage' => $this->percentage($resultCount, $availableCafeCount),
            'fully_matching_count' => $fullyMatchingCount,
            'partially_matching_count' => $partiallyMatchingCount,
            'used_comparison_data' => (bool) $context['used_comparison_data'],
            'location_only' => (bool) $context['location_only'],
            'summary' => $summary,
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function recommendations(array $context): array
    {
        $requestedFeatures = $context['requested_features'] ?? [];
        $candidates = $context['recommendation_candidates'] ?? [];

        if (! $context['filtered']) {
            return [
                'primary' => null,
                'options' => [],
                'candidate_count' => 0,
                'used_alternatives' => false,
                'conclusion' => 'Pilih fasilitas, nama kafe, atau jalan yang Anda cari.',
            ];
        }

        if (! $context['request_recognized']) {
            return [
                'primary' => null,
                'options' => [],
                'candidate_count' => 0,
                'used_alternatives' => false,
                'conclusion' => 'Saya belum mengerti permintaan itu. Coba sebutkan fasilitas, nama kafe, atau jalan.',
            ];
        }

        $ranked = collect($candidates)
            ->filter(fn (mixed $cafe): bool => is_array($cafe))
            ->values()
            ->all();
        $featureCount = count($requestedFeatures);
        $usedAlternatives = (bool) ($context['used_comparison_data'] ?? false);
        $userLocationSet = (bool) ($context['user_location_set'] ?? false);
        $locationOnly = (bool) ($context['location_only'] ?? false);

        usort($ranked, function (array $left, array $right) use ($featureCount, $userLocationSet): int {
            if ($featureCount > 0) {
                $matchDifference = count($right['matched_features'] ?? [])
                    <=> count($left['matched_features'] ?? []);
                if ($matchDifference !== 0) {
                    return $matchDifference;
                }
            }

            if ($userLocationSet) {
                $leftDistance = is_numeric($left['distance_km'] ?? null)
                    ? (float) $left['distance_km']
                    : INF;
                $rightDistance = is_numeric($right['distance_km'] ?? null)
                    ? (float) $right['distance_km']
                    : INF;
                $distanceDifference = $leftDistance <=> $rightDistance;
                if ($distanceDifference !== 0) {
                    return $distanceDifference;
                }
            }

            $leftReviews = (int) ($left['wfc_review_count'] ?? 0);
            $rightReviews = (int) ($right['wfc_review_count'] ?? 0);
            if (($leftReviews > 0) !== ($rightReviews > 0)) {
                return $rightReviews > 0 ? 1 : -1;
            }
            if ($leftReviews > 0 && $rightReviews > 0) {
                $scoreDifference = (float) ($right['wfc_avg_score'] ?? 0)
                    <=> (float) ($left['wfc_avg_score'] ?? 0);
                if ($scoreDifference !== 0) {
                    return $scoreDifference;
                }

                $reviewDifference = $rightReviews <=> $leftReviews;
                if ($reviewDifference !== 0) {
                    return $reviewDifference;
                }
            }

            return strcasecmp((string) ($left['name'] ?? ''), (string) ($right['name'] ?? ''));
        });

        if ($ranked === []) {
            $requestText = trim((string) ($context['request'] ?? ''));
            $conclusion = $locationOnly
                ? 'Lokasi diterima. Namun, belum ada titik kafe untuk dibandingkan.'
                : ($usedAlternatives
                ? 'Belum ada kafe yang cocok. Coba pilih fasilitas lain.'
                : 'Belum ada kafe yang cocok. Data belum cukup untuk menyarankan pilihan.');

            if ($requestText !== '') {
                $conclusion .= ' Permintaan: "'.$requestText.'".';
            }

            return [
                'primary' => null,
                'options' => [],
                'candidate_count' => 0,
                'used_alternatives' => $usedAlternatives,
                'conclusion' => $conclusion,
            ];
        }

        $primary = $ranked[0];
        $reviewCount = (int) ($primary['wfc_review_count'] ?? 0);
        $hasFeatureCriteria = $featureCount > 0;
        $hasExactName = is_string($context['cafe_name'] ?? null) && $context['cafe_name'] !== '';
        $hasStreet = is_string($context['street'] ?? null) && $context['street'] !== '';
        $primaryRecommendation = $hasFeatureCriteria || $hasExactName || $reviewCount > 0 || $locationOnly;
        $options = array_map(
            fn (array $cafe): array => $this->recommendationOption($cafe, $requestedFeatures, $usedAlternatives, $context),
            array_slice($ranked, 0, 3),
        );
        $primaryOption = $primaryRecommendation ? $options[0] : null;

        if ($hasFeatureCriteria) {
            $matchedCount = count($primary['matched_features'] ?? []);
            $conclusion = $usedAlternatives
                ? 'Belum ada kafe yang cocok penuh. Pilihan yang paling mendekati adalah '
                : 'Pilihan yang paling cocok adalah ';
            $conclusion .= (string) ($primary['name'] ?? 'kafe tanpa nama');
            $conclusion .= sprintf(
                '. Ada %d dari %d fasilitas yang Anda minta (%d%%) di catatan.',
                $matchedCount,
                $featureCount,
                (int) ($primary['match_score'] ?? 0),
            );
            $missingFeatures = array_values(array_diff($requestedFeatures, $primary['matched_features'] ?? []));
            if ($missingFeatures !== []) {
                $conclusion .= ' Belum ada catatan: '.implode(', ', $missingFeatures).'.';
            } else {
                $conclusion .= ' Semua fasilitas yang Anda minta ada di catatan.';
            }
            if ($usedAlternatives && ($hasStreet || $hasExactName)) {
                $conclusion .= ' Nama atau jalan yang Anda minta mungkin tidak cocok dengan pilihan ini.';
            }
        } elseif ($hasExactName) {
            $conclusion = 'Kafe '.(string) ($primary['name'] ?? '').' ditemukan.';
        } elseif ($locationOnly) {
            $conclusion = sprintf(
                '%s paling dekat dari lokasi Anda. Jaraknya sekitar %s dari titik ke titik, bukan lewat jalan.',
                (string) ($primary['name'] ?? 'Kafe pilihan'),
                $this->formatDistance((float) ($primary['distance_km'] ?? 0)),
            );
        } elseif ($primaryRecommendation && $reviewCount > 0) {
            $conclusion = sprintf(
                'Nilai rata-rata %s adalah %.1f dari 5 dari %d ulasan. Ini informasi tambahan, bukan jaminan.',
                (string) ($primary['name'] ?? 'Kafe pilihan'),
                (float) ($primary['wfc_avg_score'] ?? 0),
                $reviewCount,
            );
        } elseif ($hasStreet) {
            $conclusion = sprintf(
                'Ada %d kafe di %s. Data belum cukup untuk mengurutkan kualitasnya.',
                count($ranked),
                (string) $context['street'],
            );
        } else {
            $conclusion = 'Data belum cukup untuk menentukan kafe terbaik. Daftar ini hanya menunjukkan kafe yang cocok.';
        }

        return [
            'primary' => $primaryOption,
            'options' => $options,
            'candidate_count' => count($ranked),
            'used_alternatives' => $usedAlternatives,
            'conclusion' => $conclusion,
        ];
    }

    /**
     * @param  array<string, mixed>  $cafe
     * @param  list<string>  $requestedFeatures
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function recommendationOption(
        array $cafe,
        array $requestedFeatures,
        bool $usedAlternatives,
        array $context,
    ): array {
        $matched = $cafe['matched_features'] ?? [];
        $missing = array_values(array_diff($requestedFeatures, $matched));
        $reviewCount = (int) ($cafe['wfc_review_count'] ?? 0);
        $reasons = [];

        if ($requestedFeatures !== []) {
            $reasons[] = sprintf(
                'Ada %d dari %d fasilitas yang Anda minta.',
                count($matched),
                count($requestedFeatures),
            );
            if ($missing !== []) {
                $reasons[] = 'Belum tercatat: '.implode(', ', $missing).'.';
            }
        }

        if (! $usedAlternatives && is_string($context['street'] ?? null) && $context['street'] !== '') {
            $reasons[] = 'Alamat menyebut '.$context['street'].'.';
        }

        if (! $usedAlternatives && is_string($context['cafe_name'] ?? null) && $context['cafe_name'] !== '') {
            $reasons[] = 'Nama cocok dengan yang Anda cari.';
        }

        if ($reviewCount > 0) {
            $reasons[] = sprintf(
                'Nilai rata-rata %.1f dari 5 dari %d ulasan.',
                (float) ($cafe['wfc_avg_score'] ?? 0),
                $reviewCount,
            );
        }

        if (is_numeric($cafe['distance_km'] ?? null)) {
            $reasons[] = sprintf(
                'Jarak dari lokasi Anda sekitar %s. Ini bukan jarak jalan.',
                $this->formatDistance((float) $cafe['distance_km']),
            );
        }

        $recordedFeatures = array_values(array_unique($cafe['analysis_features'] ?? []));

        return [
            'id' => (int) ($cafe['id'] ?? 0),
            'name' => (string) ($cafe['name'] ?? 'Kafe tanpa nama'),
            'url' => $cafe['url'] ?? null,
            'address' => $cafe['address'] ?? null,
            'street' => $cafe['street'] ?? null,
            'image' => $cafe['image'] ?? null,
            'match_score' => $cafe['match_score'] ?? null,
            'distance_km' => is_numeric($cafe['distance_km'] ?? null) ? (float) $cafe['distance_km'] : null,
            'matched_features' => $matched,
            'missing_features' => $missing,
            'recorded_features' => array_slice($recordedFeatures, 0, 5),
            'wfc_avg_score' => $reviewCount > 0 ? (float) ($cafe['wfc_avg_score'] ?? 0) : null,
            'wfc_review_count' => $reviewCount,
            'reasons' => $reasons,
        ];
    }

    private function aprioriStatus(
        int $cafeCount,
        int $featureCount,
        int $candidatePairCount,
        int $frequentPairCount,
        array $rules,
        int $minimumSupportCount,
    ): string
    {
        if ($cafeCount === 0) {
            return 'Belum ada titik kafe untuk dihitung.';
        }

        if ($featureCount < 2) {
            return 'Belum cukup catatan fasilitas untuk mencari pasangan.';
        }

        if ($candidatePairCount === 0) {
            return 'Belum ada kafe yang mencatat dua fasilitas bersama.';
        }

        if ($frequentPairCount === 0) {
            return sprintf(
                'Dari %d pasangan yang diperiksa, belum ada yang muncul di setidaknya %d kafe.',
                $candidatePairCount,
                $minimumSupportCount,
            );
        }

        if ($rules === []) {
            return sprintf(
                'Ada %d pasangan yang cukup sering muncul. Belum ada pola yang lolos semua syarat. Setidaknya %.0f%% kafe dengan fasilitas pertama juga harus mencatat fasilitas kedua. Keduanya juga harus lebih sering muncul bersama daripada jika tidak berkaitan.',
                $frequentPairCount,
                self::MINIMUM_CONFIDENCE * 100,
            );
        }

        return sprintf(
            '%d pasangan sering tercatat bersama. %d pola ditampilkan.',
            $frequentPairCount,
            count($rules),
        );
    }

    /**
     * @param  array{name: string, count: int}|null  $topStreet
     * @param  list<array<string, mixed>>  $rules
     * @return list<string>
     */
    private function insights(
        int $cafeCount,
        int $cafesWithStreet,
        ?array $topStreet,
        ?string $topFeature,
        int $topFeatureCount,
        array $rules,
    ): array {
        if ($cafeCount === 0) {
            return ['Belum ada kafe di peta untuk diperiksa.'];
        }

        $insights = [];
        if ($topStreet !== null) {
            $insights[] = sprintf(
                'Nama jalan yang paling sering muncul: %s (%d dari %d kafe, %.1f%%). Ini hitungan dari alamat, bukan ukuran kepadatan kafe.',
                $topStreet['name'],
                $topStreet['count'],
                $cafeCount,
                $this->percentage($topStreet['count'], $cafeCount),
            );
        }

        $insights[] = sprintf(
            'Nama jalan tertulis di %d dari %d alamat (%.1f%%). Alamat tanpa nama jalan tidak dihitung.',
            $cafesWithStreet,
            $cafeCount,
            $this->percentage($cafesWithStreet, $cafeCount),
        );

        if ($topFeature !== null) {
            $insights[] = sprintf(
                'Fasilitas yang paling sering tercatat: %s (%d dari %d kafe, %.1f%%). Angka ini dari data, bukan pemeriksaan langsung.',
                $topFeature,
                $topFeatureCount,
                $cafeCount,
                $this->percentage($topFeatureCount, $cafeCount),
            );
        } else {
            $insights[] = 'Belum cukup catatan fasilitas untuk dibandingkan.';
        }

        if ($rules !== []) {
            $rule = $rules[0];
            $insights[] = sprintf(
                '%s dan %s tercatat bersama di %d kafe. Ini pola saja, bukan bukti sebab-akibat.',
                $rule['antecedent'],
                $rule['consequent'],
                $rule['count'],
            );
        } else {
            $insights[] = 'Belum ada pasangan fasilitas yang cukup sering muncul bersama. Belum ada kesimpulan pola yang bisa dibuat.';
        }

        return $insights;
    }

    private function percentage(int $count, int $total): float
    {
        return $total === 0 ? 0.0 : round($count / $total * 100, 1);
    }

    private function formatDistance(float $distanceKilometers): string
    {
        return $distanceKilometers < 1
            ? number_format(round($distanceKilometers * 1000), 0, ',', '.').' m'
            : number_format($distanceKilometers, 1, ',', '.').' km';
    }

    private function canonicalFeature(string $feature): string
    {
        $feature = trim($feature);
        $normalized = preg_replace('/[^a-z0-9]+/u', '', Str::lower(Str::ascii($feature))) ?? '';

        return $normalized === 'wifi' ? 'Wi-Fi' : $feature;
    }
}
