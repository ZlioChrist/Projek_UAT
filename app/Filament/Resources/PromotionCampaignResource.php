<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PromotionCampaignResource\Pages;
use App\Models\PromotionCampaign;
use App\Services\SendPromotionCampaign;
use App\Support\AuthenticatedUser;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PromotionCampaignResource extends Resource
{
    protected static ?string $model = PromotionCampaign::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationGroup = 'Manajemen Konten';

    protected static ?string $navigationLabel = 'Promo Aplikasi';

    protected static ?string $modelLabel = 'Promo';

    protected static ?string $pluralModelLabel = 'Promo Aplikasi';

    public static function canViewAny(): bool
    {
        return AuthenticatedUser::get()?->role === 'developer';
    }

    public static function canEdit(Model $record): bool
    {
        return $record->sent_at === null;
    }

    public static function canDelete(Model $record): bool
    {
        return $record->sent_at === null;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')
                ->label('Judul notifikasi')
                ->required()
                ->maxLength(120),
            Forms\Components\Textarea::make('message')
                ->label('Pesan promo')
                ->helperText('Pesan tersimpan di notifikasi pelanggan pada website dan aplikasi.')
                ->required()
                ->maxLength(500)
                ->rows(4),
            Forms\Components\Placeholder::make('delivery_note')
                ->label('Pengiriman')
                ->content('Promo masuk ke pusat notifikasi pelanggan. Notifikasi Android saat aplikasi tertutup memerlukan konfigurasi Firebase terpisah.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Judul')
                    ->searchable(),
                Tables\Columns\TextColumn::make('message')
                    ->label('Pesan')
                    ->limit(60),
                Tables\Columns\TextColumn::make('sender.name')
                    ->label('Dikirim oleh')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('sent_at')
                    ->label('Status')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('Belum dikirim'),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\EditAction::make()
                    ->disabled(fn (PromotionCampaign $record): bool => $record->sent_at !== null),
                Tables\Actions\Action::make('send')
                    ->label('Kirim ke pelanggan')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Kirim promo ke semua pelanggan?')
                    ->modalDescription('Notifikasi akan muncul di pusat notifikasi website dan aplikasi untuk semua akun pelanggan.')
                    ->visible(fn (PromotionCampaign $record): bool => $record->sent_at === null)
                    ->action(function (PromotionCampaign $record, SendPromotionCampaign $sender): void {
                        $count = $sender->send($record, (int) AuthenticatedUser::id());

                        Notification::make()
                            ->title('Promo berhasil dikirim')
                            ->body("Notifikasi tersimpan untuk {$count} pelanggan.")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\DeleteAction::make()
                    ->disabled(fn (PromotionCampaign $record): bool => $record->sent_at !== null),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPromotionCampaigns::route('/'),
            'create' => Pages\CreatePromotionCampaign::route('/create'),
            'edit' => Pages\EditPromotionCampaign::route('/{record}/edit'),
        ];
    }
}
