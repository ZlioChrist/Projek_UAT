<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Support\AuthenticatedUser;
use Filament\Pages\Page;

class QgisData extends Page
{
    protected static ?string $title = 'Data dan Panduan QGIS';

    protected static ?string $navigationLabel = 'Data dan Panduan QGIS';

    protected static ?string $navigationGroup = 'Fitur Tambahan';

    protected static ?string $navigationIcon = 'heroicon-o-map';

    protected static string $view = 'filament.pages.qgis-data';

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canAccess(): bool
    {
        return UserRole::fromUserValue(AuthenticatedUser::get()?->role) === UserRole::Developer;
    }

    protected function getViewData(): array
    {
        return [
            'downloads' => [
                ['key' => 'workbook', 'label' => 'Workbook dan tutorial QGIS', 'description' => 'Panduan dan langkah analisis.'],
                ['key' => 'public-cafes', 'label' => 'CSV titik kafe publik', 'description' => 'Koordinat kafe yang berstatus publik.'],
                ['key' => 'all-cafes', 'label' => 'CSV seluruh status kafe', 'description' => 'Data kafe untuk kebutuhan analisis internal.'],
                ['key' => 'facilities', 'label' => 'CSV fasilitas', 'description' => 'Data fasilitas kafe.'],
                ['key' => 'road-analysis', 'label' => 'CSV analisis jalan', 'description' => 'Hasil analisis alamat dan jalan.'],
                ['key' => 'additional-locations', 'label' => 'CSV lokasi tambahan', 'description' => 'Titik lokasi tambahan pada peta.'],
            ],
        ];
    }
}
