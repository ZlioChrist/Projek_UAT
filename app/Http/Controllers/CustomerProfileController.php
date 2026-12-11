<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CatalogMediaStorage;
use App\Support\WhatsAppPhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerProfileController extends Controller
{
    public function edit(Request $request): \Illuminate\View\View
    {
        $profilePhotoUrl = $request->user()->profile_photo_url;

        return view('account.profile-edit', compact('profilePhotoUrl'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone_number' => ['sometimes', 'nullable', 'string', 'max:20'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_profile_photo' => ['sometimes', 'boolean'],
        ]);
        if (array_key_exists('phone_number', $validated)) {
            $phoneNumber = blank($validated['phone_number'])
                ? null
                : WhatsAppPhoneNumber::normalize($validated['phone_number']);

            if ($validated['phone_number'] !== null && filled($validated['phone_number']) && $phoneNumber === null) {
                throw ValidationException::withMessages([
                    'phone_number' => 'Masukkan nomor Indonesia yang valid, misalnya 081234567890.',
                ]);
            }
            if (
                $phoneNumber !== null
                && User::query()->where('phone_number', $phoneNumber)->where('id', '<>', $user->id)->exists()
            ) {
                throw ValidationException::withMessages([
                    'phone_number' => 'Nomor tersebut sudah digunakan akun lain.',
                ]);
            }

            $user->phone_number = $phoneNumber;
            $user->phone_verified_at = null;
        }

        $oldPhotoPath = $user->profile_photo_path;
        $mediaDisk = app(CatalogMediaStorage::class)->diskName();
        $newPhotoPath = null;
        if ($request->hasFile('profile_photo')) {
            $newPhotoPath = $request->file('profile_photo')->storePublicly(
                'profile-photos/'.$user->id,
                $mediaDisk
            );
            if (! $newPhotoPath) {
                return back()->withErrors([
                    'profile_photo' => 'Foto profil gagal disimpan. Silakan coba lagi.',
                ])->withInput();
            }
        }

        $user->name = trim($validated['name']);
        $user->email = strtolower($validated['email']);
        if ($newPhotoPath !== null) {
            $user->profile_photo_path = $newPhotoPath;
        } elseif ($request->boolean('remove_profile_photo')) {
            $user->profile_photo_path = null;
        }
        $user->save();

        $ownedPhotoDirectory = 'profile-photos/'.$user->id.'/';
        if (
            $oldPhotoPath
            && str_starts_with($oldPhotoPath, $ownedPhotoDirectory)
            && ($newPhotoPath !== null || $request->boolean('remove_profile_photo'))
            && ! Storage::disk($mediaDisk)->delete($oldPhotoPath)
        ) {
            Log::warning('Unable to remove replaced customer profile photo.', [
                'user_id' => $user->id,
                'path' => $oldPhotoPath,
            ]);
        }

        return redirect()->route('account.profile.edit')->with('status', 'Profil berhasil diperbarui.');
    }
}
