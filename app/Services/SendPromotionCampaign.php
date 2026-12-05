<?php

namespace App\Services;

use App\Models\PromotionCampaign;
use App\Models\User;
use App\Notifications\PromotionNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SendPromotionCampaign
{
    public function send(PromotionCampaign $campaign, int $senderId): int
    {
        return DB::transaction(function () use ($campaign, $senderId): int {
            $lockedCampaign = PromotionCampaign::query()
                ->lockForUpdate()
                ->findOrFail($campaign->id);

            if ($lockedCampaign->sent_at !== null) {
                throw ValidationException::withMessages([
                    'campaign' => 'Promo ini sudah pernah dikirim.',
                ]);
            }

            $recipientCount = User::query()->where('role', 'user')->count();
            if ($recipientCount === 0) {
                throw ValidationException::withMessages([
                    'campaign' => 'Belum ada akun pelanggan yang dapat menerima promo.',
                ]);
            }

            User::query()
                ->where('role', 'user')
                ->chunkById(100, function ($users) use ($lockedCampaign): void {
                    foreach ($users as $user) {
                        $user->notify(new PromotionNotification(
                            $lockedCampaign->title,
                            $lockedCampaign->message,
                        ));
                    }
                });

            $lockedCampaign->update([
                'sent_at' => now(),
                'sent_by' => $senderId,
            ]);

            return $recipientCount;
        });
    }
}
