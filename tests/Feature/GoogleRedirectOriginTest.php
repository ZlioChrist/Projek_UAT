<?php

namespace Tests\Feature;

use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Mockery;
use Tests\TestCase;

class GoogleRedirectOriginTest extends TestCase
{
    public function test_google_redirect_uses_the_callback_for_the_current_local_or_tunnel_origin(): void
    {
        $localRedirectUri = 'http://127.0.0.1:8000/auth/google/callback';
        $tunnelRedirectUri = 'https://wadahngopi-tunnel.example/auth/google/callback';
        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
            'services.google.redirect' => $localRedirectUri,
            'services.google.redirect_uris' => [$localRedirectUri, $tunnelRedirectUri],
        ]);

        $localProvider = Mockery::mock(GoogleProvider::class);
        $localProvider->shouldReceive('redirectUrl')->once()->with($localRedirectUri)->andReturnSelf();
        $localProvider->shouldReceive('scopes')
            ->once()
            ->with(['https://www.googleapis.com/auth/user.phonenumbers.read'])
            ->andReturnSelf();
        $localProvider->shouldReceive('redirect')->once()->andReturn(new RedirectResponse('https://accounts.google.com/oauth'));
        $tunnelProvider = Mockery::mock(GoogleProvider::class);
        $tunnelProvider->shouldReceive('redirectUrl')->once()->with($tunnelRedirectUri)->andReturnSelf();
        $tunnelProvider->shouldReceive('scopes')
            ->once()
            ->with(['https://www.googleapis.com/auth/user.phonenumbers.read'])
            ->andReturnSelf();
        $tunnelProvider->shouldReceive('redirect')->once()->andReturn(new RedirectResponse('https://accounts.google.com/oauth'));

        Socialite::shouldReceive('driver')
            ->twice()
            ->with('google')
            ->andReturn($localProvider, $tunnelProvider);

        $this->get('http://127.0.0.1:8000/auth/google/customer/redirect')
            ->assertRedirect('https://accounts.google.com/oauth')
            ->assertSessionHas('auth.google.redirect_uri', $localRedirectUri);

        $this->get('https://wadahngopi-tunnel.example/auth/google/customer/redirect')
            ->assertRedirect('https://accounts.google.com/oauth')
            ->assertSessionHas('auth.google.redirect_uri', $tunnelRedirectUri);
    }
}
