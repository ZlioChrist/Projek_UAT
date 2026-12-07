<?php

use App\Services\CafeMapAnalysisService;

it('derives Apriori association rules from observed cafe feature transactions', function () {
    $result = app(CafeMapAnalysisService::class)->analyze([
        ['name' => 'A', 'street' => 'Jalan Juanda', 'analysis_features' => ['Wi-Fi', 'Parkir']],
        ['name' => 'B', 'street' => 'Jalan Juanda', 'analysis_features' => ['Wi-Fi', 'Parkir']],
        ['name' => 'C', 'street' => 'Jalan Antasari', 'analysis_features' => ['Wi-Fi']],
        ['name' => 'D', 'street' => null, 'analysis_features' => []],
    ]);

    expect($result['cafe_count'])->toBe(4)
        ->and($result['cafes_with_street'])->toBe(3)
        ->and($result['minimum_support_count'])->toBe(2)
        ->and($result['top_street']['name'])->toBe('Jalan Juanda')
        ->and($result['top_street']['count'])->toBe(2)
        ->and($result['rules'])->toContain([
            'antecedent' => 'Wi-Fi',
            'consequent' => 'Parkir',
            'count' => 2,
            'support' => 50.0,
            'confidence' => 66.7,
            'lift' => 1.33,
        ])
        ->and($result['insights'][3])->toContain('tercatat bersama di 2 kafe')
        ->and($result['insights'][3])->toContain('bukan bukti sebab-akibat');
});

it('does not report an association when observed features do not meet the Apriori thresholds', function () {
    $result = app(CafeMapAnalysisService::class)->analyze([
        ['name' => 'A', 'street' => null, 'analysis_features' => ['Wi-Fi']],
        ['name' => 'B', 'street' => null, 'analysis_features' => ['Parkir']],
        ['name' => 'C', 'street' => null, 'analysis_features' => []],
    ]);

    expect($result['rules'])->toBe([])
        ->and($result['apriori_status'])->not->toBeEmpty()
        ->and($result['insights'])->toContain(
            'Belum ada pasangan fasilitas yang cukup sering muncul bersama. Belum ada kesimpulan pola yang bisa dibuat.'
        );
});

it('provides a comparison analysis instead of empty sections when a customer request has no matches', function () {
    $result = app(CafeMapAnalysisService::class)->analyze([
        ['name' => 'Kafe A', 'street' => 'Jalan Juanda', 'analysis_features' => ['Wi-Fi', 'Parkir']],
        ['name' => 'Kafe B', 'street' => 'Jalan Juanda', 'analysis_features' => ['Wi-Fi', 'Parkir']],
    ], [
        'request' => 'kafe dengan area bermain',
        'criteria' => ['Area bermain'],
        'request_recognized' => false,
        'filtered' => true,
        'result_count' => 0,
        'available_cafe_count' => 2,
        'used_comparison_data' => true,
        'matching_cafes' => [],
    ]);

    expect($result['request_analysis']['result_count'])->toBe(0)
        ->and($result['request_analysis']['used_comparison_data'])->toBeTrue()
        ->and($result['request_analysis']['summary'])->toContain('semua 2 kafe')
        ->and($result['top_features'])->not->toBeEmpty()
        ->and($result['streets'])->not->toBeEmpty()
        ->and($result['apriori_status'])->not->toBeEmpty()
        ->and($result['insights'])->not->toBeEmpty();
});

it('reports actual match coverage and data completeness for a recognized customer request', function () {
    $result = app(CafeMapAnalysisService::class)->analyze([
        ['name' => 'Cocok Lengkap', 'street' => 'Jalan Juanda', 'analysis_features' => ['Wi-Fi'], 'match_score' => 100],
        ['name' => 'Cocok Sebagian', 'street' => null, 'analysis_features' => ['Wi-Fi'], 'match_score' => 50],
    ], [
        'request' => 'kafe dengan Wi-Fi dan parkir',
        'criteria' => ['Wi-Fi', 'Parkir'],
        'request_recognized' => true,
        'filtered' => true,
        'result_count' => 2,
        'available_cafe_count' => 4,
        'used_comparison_data' => false,
        'matching_cafes' => [
            ['match_score' => 100],
            ['match_score' => 50],
        ],
    ]);

    expect($result['request_analysis']['result_percentage'])->toBe(50.0)
        ->and($result['request_analysis']['fully_matching_count'])->toBe(1)
        ->and($result['request_analysis']['partially_matching_count'])->toBe(1)
        ->and($result['street_data_coverage_percentage'])->toBe(50.0)
        ->and($result['feature_data_coverage_percentage'])->toBe(100.0)
        ->and($result['request_analysis']['summary'])->toContain('2 dari 4 kafe');
});

it('treats common Wi-Fi label variations as the same feature', function () {
    $result = app(CafeMapAnalysisService::class)->analyze([
        ['name' => 'A', 'street' => null, 'analysis_features' => ['Wifi']],
        ['name' => 'B', 'street' => null, 'analysis_features' => ['Wi-Fi']],
    ]);

    expect($result['top_features'])->toBe([
        ['name' => 'Wi-Fi', 'count' => 2, 'percentage' => 100.0],
    ])
        ->and($result['frequent_pair_count'])->toBe(0);
});

it('recommends the cafe that satisfies the most requested features and explains the evidence', function () {
    $result = app(CafeMapAnalysisService::class)->analyze([
        [
            'name' => 'Cafe Lengkap',
            'street' => 'Jalan Juanda',
            'analysis_features' => ['Wi-Fi', 'Parkir luas'],
            'matched_features' => ['Wi-Fi', 'Parkir'],
            'missing_features' => [],
            'match_score' => 100,
            'wfc_avg_score' => 4.4,
            'wfc_review_count' => 5,
        ],
        [
            'name' => 'Cafe Sebagian',
            'street' => 'Jalan Juanda',
            'analysis_features' => ['Wi-Fi'],
            'matched_features' => ['Wi-Fi'],
            'missing_features' => ['Parkir'],
            'match_score' => 50,
            'wfc_avg_score' => 4.8,
            'wfc_review_count' => 20,
        ],
    ], [
        'request' => 'kafe dengan Wi-Fi dan parkir di Jalan Juanda',
        'criteria' => ['Wi-Fi', 'Parkir', 'Jalan Juanda'],
        'requested_features' => ['Wi-Fi', 'Parkir'],
        'request_recognized' => true,
        'filtered' => true,
        'result_count' => 2,
        'available_cafe_count' => 10,
        'used_comparison_data' => false,
        'recommendation_candidates' => [
            [
                'id' => 1,
                'name' => 'Cafe Lengkap',
                'street' => 'Jalan Juanda',
                'analysis_features' => ['Wi-Fi', 'Parkir luas'],
                'matched_features' => ['Wi-Fi', 'Parkir'],
                'missing_features' => [],
                'match_score' => 100,
                'wfc_avg_score' => 4.4,
                'wfc_review_count' => 5,
            ],
            [
                'id' => 2,
                'name' => 'Cafe Sebagian',
                'street' => 'Jalan Juanda',
                'analysis_features' => ['Wi-Fi'],
                'matched_features' => ['Wi-Fi'],
                'missing_features' => ['Parkir'],
                'match_score' => 50,
                'wfc_avg_score' => 4.8,
                'wfc_review_count' => 20,
            ],
        ],
        'street' => 'Jalan Juanda',
        'cafe_name' => null,
    ]);

    expect($result['recommendations']['primary']['name'])->toBe('Cafe Lengkap')
        ->and($result['recommendations']['primary']['match_score'])->toBe(100)
        ->and($result['recommendations']['primary']['reasons'])->toContain('Ada 2 dari 2 fasilitas yang Anda minta.')
        ->and($result['recommendations']['conclusion'])->toContain('Ada 2 dari 2 fasilitas');
});

it('does not present a feature alternative as satisfying an unmatched location request', function () {
    $result = app(CafeMapAnalysisService::class)->analyze([
        [
            'id' => 3,
            'name' => 'Cafe Alternatif',
            'street' => 'Jalan Antasari',
            'analysis_features' => ['Wi-Fi', 'Parkir'],
            'matched_features' => ['Wi-Fi', 'Parkir'],
            'missing_features' => [],
            'match_score' => 100,
        ],
    ], [
        'request' => 'kafe dengan Wi-Fi di Jalan Juanda',
        'criteria' => ['Wi-Fi', 'Jalan Juanda'],
        'requested_features' => ['Wi-Fi'],
        'request_recognized' => true,
        'filtered' => true,
        'result_count' => 0,
        'available_cafe_count' => 4,
        'used_comparison_data' => true,
        'matching_cafes' => [],
        'recommendation_candidates' => [[
            'id' => 3,
            'name' => 'Cafe Alternatif',
            'street' => 'Jalan Antasari',
            'analysis_features' => ['Wi-Fi', 'Parkir'],
            'matched_features' => ['Wi-Fi'],
            'missing_features' => [],
            'match_score' => 100,
        ]],
        'street' => 'Jalan Juanda',
        'cafe_name' => null,
    ]);

    expect($result['recommendations']['primary']['name'])->toBe('Cafe Alternatif')
        ->and($result['recommendations']['used_alternatives'])->toBeTrue()
        ->and($result['recommendations']['conclusion'])->toContain('paling mendekati')
        ->and($result['recommendations']['conclusion'])->toContain('mungkin tidak cocok dengan pilihan ini');
});

it('recommends the nearest mapped cafe when the user provides only their location', function () {
    $result = app(CafeMapAnalysisService::class)->analyze([
        ['id' => 1, 'name' => 'Cafe Jauh', 'street' => 'Jalan A', 'analysis_features' => [], 'distance_km' => 3.2],
        ['id' => 2, 'name' => 'Cafe Terdekat', 'street' => 'Jalan B', 'analysis_features' => [], 'distance_km' => 0.45],
    ], [
        'request' => '',
        'criteria' => ['Lokasi saya'],
        'request_recognized' => true,
        'filtered' => true,
        'result_count' => 2,
        'available_cafe_count' => 2,
        'used_comparison_data' => false,
        'location_only' => true,
        'user_location_set' => true,
        'recommendation_candidates' => [
            ['id' => 1, 'name' => 'Cafe Jauh', 'street' => 'Jalan A', 'analysis_features' => [], 'distance_km' => 3.2],
            ['id' => 2, 'name' => 'Cafe Terdekat', 'street' => 'Jalan B', 'analysis_features' => [], 'distance_km' => 0.45],
        ],
    ]);

    expect($result['request_analysis']['location_only'])->toBeTrue()
        ->and($result['request_analysis']['summary'])->toContain('Jarak dihitung dari titik Anda')
        ->and($result['recommendations']['primary']['name'])->toBe('Cafe Terdekat')
        ->and($result['recommendations']['primary']['distance_km'])->toBe(0.45)
        ->and($result['recommendations']['primary']['reasons'])->toContain('Jarak dari lokasi Anda sekitar 450 m. Ini bukan jarak jalan.')
        ->and($result['recommendations']['options'][1]['reasons'])->toContain('Jarak dari lokasi Anda sekitar 3,2 km. Ini bukan jarak jalan.')
        ->and($result['recommendations']['conclusion'])->toContain('paling dekat dari lokasi Anda')
        ->and($result['recommendations']['conclusion'])->toContain('450 m')
        ->and($result['recommendations']['conclusion'])->toContain('bukan lewat jalan');
});
