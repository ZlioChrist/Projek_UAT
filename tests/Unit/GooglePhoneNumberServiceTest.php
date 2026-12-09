<?php

namespace Tests\Unit;

use App\Services\GooglePhoneNumberService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GooglePhoneNumberServiceTest extends TestCase
{
    public function test_it_returns_the_primary_indonesian_profile_phone_number(): void
    {
        Http::fake([
            'https://people.googleapis.com/v1/people/me*' => Http::response([
                'phoneNumbers' => [
                    ['value' => '081111111111', 'metadata' => ['primary' => false]],
                    ['value' => '+62 812-3456-7890', 'metadata' => ['primary' => true]],
                ],
            ]),
        ]);

        $phoneNumber = app(GooglePhoneNumberService::class)->retrieve('test-access-token');

        $this->assertSame('6281234567890', $phoneNumber);
        Http::assertSent(function (Request $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return str_starts_with($request->url(), 'https://people.googleapis.com/v1/people/me?')
                && $request->hasHeader('Authorization', 'Bearer test-access-token')
                && ($query['personFields'] ?? null) === 'phoneNumbers';
        });
    }

    public function test_it_returns_null_when_google_has_no_usable_phone_number(): void
    {
        Http::fake([
            'https://people.googleapis.com/v1/people/me*' => Http::response([
                'phoneNumbers' => [
                    ['value' => '+1 202 555 0142'],
                ],
            ]),
        ]);

        $this->assertNull(app(GooglePhoneNumberService::class)->retrieve('test-access-token'));
    }

    public function test_it_falls_back_to_manual_entry_when_google_does_not_allow_phone_access(): void
    {
        Http::fake([
            'https://people.googleapis.com/v1/people/me*' => Http::response(['error' => 'insufficient scope'], 403),
        ]);

        $this->assertNull(app(GooglePhoneNumberService::class)->retrieve('test-access-token'));
    }
}
