<?php

namespace App\Services;

use App\Models\Cafe;
use Illuminate\Support\Str;

class CafeAddressService
{
    public function streetFromAddress(?string $address): ?string
    {
        if (! is_string($address) || trim($address) === '') {
            return null;
        }

        if (! preg_match(
            '/(?:^|[\s,])(?<type>jalan|jl\.?|jln\.?|gang|gg\.?)\s+(?<street>[^,;]+)/iu',
            $address,
            $matches
        )) {
            return null;
        }

        $street = trim($matches['street']);
        $street = preg_replace('/\s*\(.*$/u', '', $street) ?? $street;
        $street = preg_replace('/\s+(?:no\.?|nomor|blok|km\.?)\s*[\pL\pN].*$/iu', '', $street) ?? $street;
        $street = trim($street, " \t\n\r\0\x0B.");

        if ($street === '') {
            return null;
        }

        $type = preg_match('/^(?:gang|gg\.?)/iu', $matches['type']) === 1
            ? 'Gang'
            : 'Jalan';

        return $type.' '.$street;
    }

    public function normalizeStreet(string $street): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::ascii(mb_strtolower($street))) ?? '');
    }

    /**
     * @param  iterable<Cafe>  $cafes
     * @return list<array{name: string, count: int, cafes: list<array{id: int, name: string, address: ?string}>}>
     */
    public function groupByStreet(iterable $cafes): array
    {
        $groups = [];

        foreach ($cafes as $cafe) {
            $street = $this->streetFromAddress($cafe->address) ?? 'Nama jalan belum tercantum';
            $key = $this->normalizeStreet($street);
            $groups[$key] ??= [
                'name' => $street,
                'count' => 0,
                'cafes' => [],
            ];
            $groups[$key]['count']++;
            $groups[$key]['cafes'][] = [
                'id' => (int) $cafe->id,
                'name' => $cafe->name,
                'address' => $cafe->address,
            ];
        }

        $groups = array_values($groups);
        usort($groups, static fn (array $left, array $right): int => (
            $right['count'] <=> $left['count']
        ) ?: strcasecmp($left['name'], $right['name']));

        return $groups;
    }
}
