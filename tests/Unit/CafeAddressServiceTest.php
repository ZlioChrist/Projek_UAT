<?php

use App\Models\Cafe;
use App\Services\CafeAddressService;

it('extracts canonical street names from supported Indonesian address prefixes', function () {
    $service = new CafeAddressService;

    expect($service->streetFromAddress('Jl. Juanda 2 (Simpang Jl. Wijaya Kusuma), Samarinda'))
        ->toBe('Jalan Juanda 2')
        ->and($service->streetFromAddress('Jl. Ir. H. Juanda No.25A, Samarinda'))
        ->toBe('Jalan Ir. H. Juanda')
        ->and($service->streetFromAddress('Kawasan pusat kota, Samarinda'))
        ->toBeNull();
});

it('groups street labels by exact normalized name instead of similar tokens', function () {
    $service = new CafeAddressService;
    $createCafe = static function (int $id, string $name, string $address): Cafe {
        $cafe = new Cafe;
        $cafe->setRawAttributes([
            'id' => $id,
            'name' => $name,
            'address' => $address,
        ]);

        return $cafe;
    };
    $cafes = [
        $createCafe(1, 'Cafe Juanda 2', 'Jl. Juanda 2 No. 10, Samarinda'),
        $createCafe(2, 'Kedai Juanda 2', 'Jalan Juanda 2, Samarinda'),
        $createCafe(3, 'Cafe Juanda 2B', 'Jl. Juanda 2B No. 2, Samarinda'),
        $createCafe(4, 'Cafe Juanda 3', 'Jl. Juanda 3 No. 2, Samarinda'),
    ];

    $groups = $service->groupByStreet($cafes);

    expect($groups)
        ->toHaveCount(3)
        ->and($groups[0]['name'])
        ->toBe('Jalan Juanda 2')
        ->and($groups[0]['count'])
        ->toBe(2)
        ->and($groups[1]['name'])
        ->toBe('Jalan Juanda 2B')
        ->and($groups[2]['name'])
        ->toBe('Jalan Juanda 3');
});
