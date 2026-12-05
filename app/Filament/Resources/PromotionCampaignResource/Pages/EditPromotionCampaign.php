<?php

namespace App\Filament\Resources\PromotionCampaignResource\Pages;

use App\Filament\Resources\PromotionCampaignResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPromotionCampaign extends EditRecord
{
    protected static string $resource = PromotionCampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->disabled(fn (): bool => $this->record->sent_at !== null),
        ];
    }
}
