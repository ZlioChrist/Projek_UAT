<?php

namespace App\Services;

use App\Support\WhatsAppPhoneNumber;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GooglePhoneNumberService
{
    public const PHONE_NUMBER_SCOPE = 'https://www.googleapis.com/auth/user.phonenumbers.read';

    public function retrieve(string $accessToken): ?string
    {
        try {
            $response = Http::acceptJson()
                ->withToken($accessToken)
                ->timeout(8)
                ->get('https://people.googleapis.com/v1/people/me', [
                    'personFields' => 'phoneNumbers',
                    'sources' => 'READ_SOURCE_TYPE_PROFILE',
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Google phone number lookup could not reach the People API.', [
                'exception' => $exception::class,
            ]);

            return null;
        }

        if (! $response->successful()) {
            Log::notice('Google phone number is unavailable from the People API.', [
                'status' => $response->status(),
            ]);

            return null;
        }

        $phoneNumbers = $response->json('phoneNumbers', []);
        if (! is_array($phoneNumbers)) {
            return null;
        }

        $phoneNumbers = array_values(array_filter($phoneNumbers, 'is_array'));
        usort(
            $phoneNumbers,
            static fn (array $left, array $right): int => (int) data_get($right, 'metadata.primary', false)
                <=> (int) data_get($left, 'metadata.primary', false),
        );

        foreach ($phoneNumbers as $phoneNumber) {
            if (! is_string($phoneNumber['value'] ?? null)) {
                continue;
            }

            $normalized = WhatsAppPhoneNumber::normalize($phoneNumber['value']);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        return null;
    }
}
