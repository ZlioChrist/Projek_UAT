<?php

use App\Services\GeminiCafeSearchIntentService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

it('parses structured cafe intent and filters unavailable feature keys', function () {
    config([
        'services.gemini.api_key' => 'test-gemini-api-key',
        'services.gemini.search_model' => 'gemini-3.5-flash-lite',
    ]);
    Http::fake([
        'generativelanguage.googleapis.com/v1beta/models/*:generateContent' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => '{"intent":"search","location_type":"street","location":"Jalan Antasari","cafe_name":null,"features":["wifi","unknown"]}',
                    ]],
                ],
            ]],
        ]),
    ]);

    $intent = app(GeminiCafeSearchIntentService::class)->parse(
        'Ada kafe dengan wifi di Jalan Antasari?',
        [
            ['key' => 'wifi', 'label' => 'Wi-Fi', 'aliases' => ['wifi']],
            ['key' => 'mushola', 'label' => 'Mushola', 'aliases' => ['mushola']],
        ],
    );

    expect($intent)->toBe([
        'intent' => 'search',
        'location_type' => 'street',
        'location' => 'Jalan Antasari',
        'cafe_name' => null,
        'features' => ['wifi'],
    ]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent'
        && $request->hasHeader('x-goog-api-key', 'test-gemini-api-key')
        && json_decode($request['contents'][0]['parts'][0]['text'], true)['question'] === 'Ada kafe dengan wifi di Jalan Antasari?'
        && $request['generationConfig']['responseMimeType'] === 'application/json'
        && $request['generationConfig']['maxOutputTokens'] === 300);
});

it('rejects empty Gemini intent responses', function () {
    config(['services.gemini.api_key' => 'test-gemini-api-key']);
    Http::fake([
        'generativelanguage.googleapis.com/v1beta/models/*:generateContent' => Http::response([
            'candidates' => [],
        ]),
    ]);

    expect(fn () => app(GeminiCafeSearchIntentService::class)->parse('Tolong carikan kafe', []))
        ->toThrow(UnexpectedValueException::class, 'Gemini returned an empty cafe search intent.');
});
