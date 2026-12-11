<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Services\CatalogMediaStorage;
use Database\Factories\UserFactory;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class User extends Authenticatable implements FilamentUser, HasAvatar
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            $conversations = $user->geminiChatConversations()->with('messages')->get();

            foreach ($conversations as $conversation) {
                foreach ($conversation->messages as $message) {
                    if ($message->image_path !== null
                        && Storage::disk('local')->exists($message->image_path)
                        && ! Storage::disk('local')->delete($message->image_path)) {
                        throw new RuntimeException('A Gemini chat image could not be deleted.');
                    }
                }
            }

            foreach ($user->aiPromptPreviews as $preview) {
                if (Storage::disk('local')->exists($preview->image_path)
                    && ! Storage::disk('local')->delete($preview->image_path)) {
                    throw new RuntimeException('An AI prompt preview could not be deleted.');
                }
            }
        });
    }

    public function canAccessPanel(Panel $panel): bool
    {
        $role = UserRole::fromUserValue($this->role);

        return $role?->canAccessPanel() ?? false;
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->profile_photo_url;
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        return app(CatalogMediaStorage::class)->url($this->profile_photo_path);
    }

    public function cafes()
    {
        return $this->hasMany(Cafe::class, 'owner_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function merchantApplications(): HasMany
    {
        return $this->hasMany(MerchantApplication::class);
    }

    public function roasteries()
    {
        return $this->hasMany(Roastery::class, 'owner_id');
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    public function userBadges(): HasMany
    {
        return $this->hasMany(UserBadge::class);
    }

    public function geminiChatConversations(): HasMany
    {
        return $this->hasMany(GeminiChatConversation::class);
    }

    public function aiPromptPreviews(): HasMany
    {
        return $this->hasMany(AiPromptPreview::class);
    }

    /**
     * Get the count of unique cafes visited.
     */
    public function getUniqueCafeVisitsAttribute(): int
    {
        return $this->checkIns()->distinct('cafe_id')->count('cafe_id');
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'profile_photo_path',
        'google_id',
        'phone_number',
        'phone_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    /**
     * Check if user has a specific role.
     */
    public function hasRole(UserRole $role): bool
    {
        return UserRole::fromUserValue($this->role) === $role;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
