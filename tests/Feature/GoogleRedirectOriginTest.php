<?php

namespace Tests\Feature;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Mockery;
use Tests\TestCase;

class GoogleRedirectOriginTest extends TestCase
{
    public function test_google_oauth_rate_limit_is_scoped_to_the_browser_session(): void
    {
        $limiter = RateLimiter::limiter('google-oauth');
        $session = app('session')->driver('array');

        $customerSessionId = str_repeat('c', 40);
        $session->setId($customerSessionId);
        $customerRequest = Request::create('/auth/google/customer/redirect');
        $customerRequest->setLaravelSession($session);
        $customerLimitKey = $limiter($customerRequest)->key;

        $adminSessionId = str_repeat('a', 40);
        $session->setId($adminSessionId);
        $adminRequest = Request::create('/admin/auth/google/redirect');
        $adminRequest->setLaravelSession($session);

        $this->assertSame('google-oauth:'.$customerSessionId, $customerLimitKey);
        $this->assertSame('google-oauth:'.$adminSessionId, $limiter($adminRequest)->key);
    }

    public function test_google_redirect_uses_the_callback_for_the_current_local_or_production_origin(): void
    {
        $localRedirectUri = 'http://127.0.0.1:8000/auth/google/callback';
        $productionRedirectUri = 'https://wadahngopi.wasmer.app/auth/google/callback';
        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
            'services.google.redirect' => $localRedirectUri,
            'services.google.redirect_uris' => [$localRedirectUri, $productionRedirectUri],
        ]);

        $localProvider = Mockery::mock(GoogleProvider::class);
        $localProvider->shouldReceive('redirectUrl')->once()->with($localRedirectUri)->andReturnSelf();
        $localProvider->shouldReceive('scopes')
            ->once()
            ->with(['openid', 'profile', 'email'])
            ->andReturnSelf();
        $localProvider->shouldReceive('redirect')->once()->andReturn(new RedirectResponse('https://accounts.google.com/oauth'));
        $productionProvider = Mockery::mock(GoogleProvider::class);
        $productionProvider->shouldReceive('redirectUrl')->once()->with($productionRedirectUri)->andReturnSelf();
        $productionProvider->shouldReceive('scopes')
            ->once()
            ->with(['openid', 'profile', 'email'])
            ->andReturnSelf();
        $productionProvider->shouldReceive('redirect')->once()->andReturn(new RedirectResponse('https://accounts.google.com/oauth'));

        Socialite::shouldReceive('driver')
            ->twice()
            ->with('google')
            ->andReturn($localProvider, $productionProvider);

        $this->get('http://127.0.0.1:8000/auth/google/customer/redirect')
            ->assertRedirect('https://accounts.google.com/oauth')
            ->assertSessionHas('auth.google.redirect_uri', $localRedirectUri);

        $this->get('https://wadahngopi.wasmer.app/auth/google/customer/redirect')
            ->assertRedirect('https://accounts.google.com/oauth')
            ->assertSessionHas('auth.google.redirect_uri', $productionRedirectUri);
    }
}
