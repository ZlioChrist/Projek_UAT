<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class ExternalAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['filesystems.catalog_media_disk' => 'public']);
    }

    public function test_google_can_create_a_verified_customer_but_never_an_admin_account(): void
    {
        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
            'services.google.redirect' => 'https://wadahngopi.test/auth/google/callback',
        ]);
        session(['auth.google.audience' => 'customer']);
        $this->mockGoogleUser([
            'sub' => 'google-customer-1',
            'email' => 'coffee.customer@example.test',
            'email_verified' => true,
            'name' => 'Google Customer',
        ]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('account'));

        $customer = User::where('email', 'coffee.customer@example.test')->firstOrFail();
        $this->assertSame('user', $customer->role);
        $this->assertSame('google-customer-1', $customer->google_id);
        $this->assertNotNull($customer->email_verified_at);
        $this->assertAuthenticatedAs($customer, 'customer');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_google_login_downloads_and_stores_the_profile_photo(): void
    {
        Storage::fake('public');
        $imageBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC');
        Http::fake([
            'https://lh3.googleusercontent.com/*' => Http::response($imageBytes, 200, [
                'Content-Type' => 'image/png',
            ]),
        ]);
        session(['auth.google.audience' => 'customer']);
        $this->mockGoogleUser([
            'sub' => 'google-customer-with-avatar',
            'email' => 'avatar.customer@example.test',
            'email_verified' => true,
            'name' => 'Avatar Customer',
            'avatar' => 'https://lh3.googleusercontent.com/a/test-avatar',
        ]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('account'));

        $customer = User::where('email', 'avatar.customer@example.test')->firstOrFail();
        $this->assertStringStartsWith('profile-photos/'.$customer->id.'/google-', $customer->profile_photo_path);
        $this->assertStringEndsWith('.png', $customer->profile_photo_path);
        Storage::disk('public')->assertExists($customer->profile_photo_path);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://lh3.googleusercontent.com/a/test-avatar');
    }

    public function test_google_login_keeps_the_google_avatar_url_when_the_server_cannot_download_it(): void
    {
        Storage::fake('public');
        Http::fake([
            'https://lh3.googleusercontent.com/*' => Http::response('', 503),
        ]);
        session(['auth.google.audience' => 'customer']);
        $avatarUrl = 'https://lh3.googleusercontent.com/a/test-avatar';
        $this->mockGoogleUser([
            'sub' => 'google-customer-avatar-fallback',
            'email' => 'avatar.fallback@example.test',
            'email_verified' => true,
            'name' => 'Avatar Fallback Customer',
            'avatar' => $avatarUrl,
        ]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('account'));

        $customer = User::where('email', 'avatar.fallback@example.test')->firstOrFail();
        $this->assertSame($avatarUrl, $customer->profile_photo_path);
        $this->assertSame($avatarUrl, $customer->profile_photo_url);
    }

    public function test_google_phone_number_is_imported_when_scope_is_approved_and_number_is_missing(): void
    {
        Http::fake([
            'https://people.googleapis.com/v1/people/me*' => Http::response([
                'phoneNumbers' => [
                    ['value' => '+62 812-3456-7890', 'metadata' => ['primary' => true]],
                ],
            ]),
        ]);
        session(['auth.google.audience' => 'customer']);
        $this->mockGoogleUser([
            'sub' => 'google-customer-with-phone',
            'email' => 'phone.customer@example.test',
            'email_verified' => true,
            'name' => 'Phone Customer',
            'approved_scopes' => ['https://www.googleapis.com/auth/user.phonenumbers.read'],
        ]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('account'));

        $customer = User::where('email', 'phone.customer@example.test')->firstOrFail();
        $this->assertSame('6281234567890', $customer->phone_number);
        $this->assertNull($customer->phone_verified_at);
        Http::assertSent(fn ($request): bool => str_starts_with(
            $request->url(),
            'https://people.googleapis.com/v1/people/me?',
        ) && $request->hasHeader('Authorization', 'Bearer fake-access-token'));
    }

    public function test_google_login_does_not_replace_an_existing_phone_number(): void
    {
        $customer = User::factory()->create([
            'email' => 'manual.phone@example.test',
            'google_id' => 'google-customer-manual-phone',
            'role' => 'user',
            'phone_number' => '628111222333',
        ]);
        Http::fake();
        session(['auth.google.audience' => 'customer']);
        $this->mockGoogleUser([
            'sub' => 'google-customer-manual-phone',
            'email' => 'manual.phone@example.test',
            'email_verified' => true,
            'name' => 'Manual Phone Customer',
            'approved_scopes' => ['https://www.googleapis.com/auth/user.phonenumbers.read'],
        ]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('account'));

        $this->assertSame('628111222333', $customer->fresh()->phone_number);
        Http::assertNothingSent();
    }

    public function test_google_login_replaces_an_existing_profile_photo_with_the_google_avatar(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create([
            'email' => 'replace.avatar@example.test',
            'google_id' => 'google-customer-replace-avatar',
            'role' => 'user',
        ]);
        $oldPhotoPath = 'profile-photos/'.$customer->id.'/manual-photo.jpg';
        Storage::disk('public')->put($oldPhotoPath, 'old photo');
        $customer->profile_photo_path = $oldPhotoPath;
        $customer->save();
        $imageBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC');
        Http::fake([
            'https://lh3.googleusercontent.com/*' => Http::response($imageBytes, 200, [
                'Content-Type' => 'image/png',
            ]),
        ]);
        session(['auth.google.audience' => 'customer']);
        $this->mockGoogleUser([
            'sub' => 'google-customer-replace-avatar',
            'email' => 'replace.avatar@example.test',
            'email_verified' => true,
            'name' => 'Avatar Customer',
            'avatar' => 'https://lh3.googleusercontent.com/a/replacement-avatar',
        ]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('account'));

        $newPhotoPath = $customer->fresh()->profile_photo_path;
        $this->assertStringStartsWith('profile-photos/'.$customer->id.'/google-', $newPhotoPath);
        $this->assertNotSame($oldPhotoPath, $newPhotoPath);
        Storage::disk('public')->assertExists($newPhotoPath);
        Storage::disk('public')->assertMissing($oldPhotoPath);
    }

    public function test_google_customer_login_rejects_an_unverified_email(): void
    {
        session(['auth.google.audience' => 'customer']);
        $this->mockGoogleUser([
            'sub' => 'google-unverified-1',
            'email' => 'unverified@example.test',
            'email_verified' => false,
            'name' => 'Unverified',
        ]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('auth');

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest('customer');
    }

    public function test_google_admin_login_only_uses_an_existing_admin_account(): void
    {
        $admin = User::factory()->create([
            'email' => 'existing.admin@example.test',
            'role' => 'admin',
        ]);
        session(['auth.google.audience' => 'admin']);
        $this->mockGoogleUser([
            'sub' => 'google-admin-1',
            'email' => 'existing.admin@example.test',
            'email_verified' => true,
            'name' => 'Existing Admin',
        ]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin, 'web');
        $this->assertSame('google-admin-1', $admin->fresh()->google_id);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_google_does_not_create_an_admin_account(): void
    {
        session(['auth.google.audience' => 'admin']);
        $this->mockGoogleUser([
            'sub' => 'google-unregistered-admin-1',
            'email' => 'new.admin@example.test',
            'email_verified' => true,
            'name' => 'Unregistered Admin',
        ]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('auth');

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest('web');
    }

    private function mockGoogleUser(array $attributes): void
    {
        $googleUser = (new GoogleUser)
            ->setRaw($attributes)
            ->map([
                'id' => $attributes['sub'],
                'email' => $attributes['email'],
                'name' => $attributes['name'],
                'avatar' => $attributes['avatar'] ?? null,
            ]);
        $googleUser->setToken('fake-access-token')
            ->setApprovedScopes($attributes['approved_scopes'] ?? []);
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('redirectUrl')
            ->once()
            ->with(session('auth.google.redirect_uri', config('services.google.redirect')))
            ->andReturnSelf();
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);
    }
}
