<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Support\AuthenticatedUser;
use Illuminate\Http\Response;

class DeveloperQgisDownloadController
{
    private const FILES = [
        'workbook' => 'WadahNgopi_QGIS.xlsx',
        'public-cafes' => 'wadahngopi_kafe_qgis.csv',
        'all-cafes' => 'wadahngopi_kafe_lengkap_qgis.csv',
        'facilities' => 'wadahngopi_fasilitas_qgis.csv',
        'road-analysis' => 'wadahngopi_analisis_jalan_qgis.csv',
        'additional-locations' => 'wadahngopi_lokasi_tambahan_qgis.csv',
    ];

    public function __invoke(string $file): Response|\Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        abort_unless(
            UserRole::fromUserValue(AuthenticatedUser::get()?->role) === UserRole::Developer,
            403,
        );

        $filename = self::FILES[$file] ?? abort(404);
        $path = resource_path('qgis-downloads/'.$filename);

        abort_unless(is_file($path), 404);

        return response()->download($path, $filename);
    }
}
