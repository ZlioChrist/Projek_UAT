<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\CatalogMediaStorage;
use App\Services\GooglePhoneNumberService;
use App\Services\GoogleProfilePhotoService;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class SocialAuthController extends Controller
{
    public function redirect(string $audience): RedirectResponse
    {
        abort_unless(in_array($audience, ['customer', 'admin'], true), 404);
        abort_unless($this->isGoogleConfigured(), 503, 'Login Google belum dikonfigurasi.');

        $redirectUri = $this->googleRedirectUriForCurrentOrigin();
        session([
            'auth.google.audience' => $audience,
            'auth.google.redirect_uri' => $redirectUri,
        ]);

        return Socialite::driver('google')
            ->redirectUrl($redirectUri)
            ->scopes([
                'openid',
                'profile',
                'email',
                GooglePhoneNumberService::PHONE_NUMBER_SCOPE,
            ])
            ->redirect();
    }

    public function callback(): RedirectResponse
    {
        $audience = session()->pull('auth.google.audience');
        $redirectUri = session()->pull('auth.google.redirect_uri', config('services.google.redirect'));
        if (! in_array($audience, ['customer', 'admin'], true)) {
            return redirect()->route('login')->withErrors([
                'auth' => 'Sesi login Google tidak valid. Silakan mulai kembali.',
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')->redirectUrl($redirectUri)->user();
        } catch (InvalidStateException $exception) {
            return $this->loginPage($audience, 'Sesi Google kedaluwarsa atau tidak valid. Silakan coba lagi.');
        } catch (GuzzleException $exception) {
            Log::warning('Google sign-in failed.', ['exception' => $exception::class]);

            return $this->loginPage($audience, 'Login Google gagal dihubungi. Silakan coba lagi.');
        }

        $rawUser = $googleUser->getRaw();
        $email = strtolower(trim((string) $googleUser->getEmail()));
        $googleId = trim((string) $googleUser->getId());
        $emailVerified = filter_var($rawUser['email_verified'] ?? false, FILTER_VALIDATE_BOOL);

        if (! $emailVerified || ! filter_var($email, FILTER_VALIDATE_EMAIL) || $googleId === '') {
            return $this->loginPage($audience, 'Google harus memberikan email terverifikasi untuk login.');
        }

        $user = User::query()->where('google_id', $googleId)->first();
        if ($user && ! $this->userMatchesAudience($user, $audience)) {
            return $this->loginPage($audience, 'Akun Google ini tidak memiliki akses untuk halaman tersebut.');
        }
        if ($user && ! hash_equals(strtolower($user->email), $email)) {
            return $this->loginPage($audience, 'Email Google berubah. Hubungi pengelola untuk memperbarui tautan akun.');
        }

        if (! $user) {
            $user = User::query()->where('email', $email)->first();

            if ($user && ! $this->userMatchesAudience($user, $audience)) {
                return $this->loginPage($audience, 'Akun Google ini tidak memiliki akses untuk halaman tersebut.');
            }

            if ($user && $user->google_id && ! hash_equals($user->google_id, $googleId)) {
                return $this->loginPage($audience, 'Akun ini sudah ditautkan ke akun Google lain.');
            }

            if (! $user && $audience === 'admin') {
                return $this->loginPage($audience, 'Akun admin harus dibuat terlebih dahulu oleh pengelola.');
            }

            if (! $user) {
                $user = User::query()->create([
                    'name' => trim((string) $googleUser->getName()) ?: $email,
                    'email' => $email,
                    'password' => bin2hex(random_bytes(32)),
                    'role' => UserRole::User->value,
                    'google_id' => $googleId,
                ]);
                $user->email_verified_at = now();
                $user->save();
            } else {
                $user->google_id = $googleId;
                $user->email_verified_at ??= now();
                $user->save();
            }
        }

        $this->syncGooglePhoneNumber($user, $googleUser->token, $googleUser->approvedScopes ?? []);
        $this->syncGoogleAvatar($user, $googleUser->getAvatar());

        $guard = $audience === 'admin' ? 'web' : 'customer';
        Auth::guard($guard)->login($user);
        request()->session()->regenerate();

        return redirect($audience === 'admin' ? '/admin' : route('account'));
    }

    private function isGoogleConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    private function syncGoogleAvatar(User $user, ?string $avatarUrl): void
    {
        if (! filled($avatarUrl)) {
            return;
        }

        $photoService = app(GoogleProfilePhotoService::class);
        $path = $photoService->store($avatarUrl, (int) $user->getKey());
        if ($path === null) {
            if (! $photoService->isSupportedGoogleAvatarUrl($avatarUrl)) {
                return;
            }

            $path = $avatarUrl;
            Log::notice('Google profile photo will use its original URL because storing a copy failed.', [
                'user_id' => $user->id,
            ]);
        }

        $mediaDisk = app(CatalogMediaStorage::class)->diskName();
        $oldPhotoPath = $user->profile_photo_path;
        $ownedPhotoDirectory = 'profile-photos/'.$user->id.'/';
        $user->profile_photo_path = $path;
        if (! $user->save()) {
            if (str_starts_with($path, $ownedPhotoDirectory)) {
                Storage::disk($mediaDisk)->delete($path);
            }
            Log::warning('Google profile photo path could not be saved to the user account.', [
                'user_id' => $user->id,
            ]);

            return;
        }

        if (
            $oldPhotoPath
            && str_starts_with($oldPhotoPath, $ownedPhotoDirectory)
            && $oldPhotoPath !== $path
            && ! Storage::disk($mediaDisk)->delete($oldPhotoPath)
        ) {
            Log::warning('Unable to remove the replaced profile photo after Google sign-in.', [
                'user_id' => $user->id,
                'path' => $oldPhotoPath,
            ]);
        }
    }

    private function syncGooglePhoneNumber(User $user, ?string $accessToken, array $approvedScopes): void
    {
        if (filled($user->phone_number) || ! filled($accessToken)) {
            return;
        }

        if (! in_array(GooglePhoneNumberService::PHONE_NUMBER_SCOPE, $approvedScopes, true)) {
            Log::notice('Google phone number was not imported because the profile phone scope was not approved.', [
                'user_id' => $user->id,
            ]);

            return;
        }

        $phoneNumber = app(GooglePhoneNumberService::class)->retrieve($accessToken);
        if ($phoneNumber === null) {
            Log::notice('Google did not provide a usable profile phone number.', [
                'user_id' => $user->id,
            ]);

            return;
        }

        if (User::query()->where('phone_number', $phoneNumber)->where('id', '<>', $user->id)->exists()) {
            Log::notice('Google phone number was not imported because it is already linked to another account.', [
                'user_id' => $user->id,
            ]);

            return;
        }

        $user->phone_number = $phoneNumber;
        $user->phone_verified_at = null;
        if (! $user->save()) {
            Log::warning('Google phone number could not be saved to the user account.', [
                'user_id' => $user->id,
            ]);
        }
    }

    private function googleRedirectUriForCurrentOrigin(): string
    {
        $currentOrigin = strtolower(request()->getSchemeAndHttpHost());

        foreach (config('services.google.redirect_uris', [config('services.google.redirect')]) as $redirectUri) {
            $parts = parse_url($redirectUri);
            if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
                continue;
            }

            $configuredOrigin = strtolower($parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : ''));
            if ($configuredOrigin === $currentOrigin && ($parts['path'] ?? '') === '/auth/google/callback') {
                return $redirectUri;
            }
        }

        abort(400, 'Google OAuth redirect URI is not configured for this application address.');
    }

    private function userMatchesAudience(User $user, string $audience): bool
    {
        $role = UserRole::fromUserValue($user->role);

        return $audience === 'customer'
            ? $role === UserRole::User
            : in_array($role, [UserRole::Developer, UserRole::Admin, UserRole::Roastery], true);
    }

    private function loginPage(string $audience, string $message): RedirectResponse
    {
        $route = $audience === 'admin' ? '/admin/login' : route('login');

        return redirect($route)->withErrors(['auth' => $message]);
    }
}
