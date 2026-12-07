<?php

use App\Filament\Pages\QgisData;
use App\Models\User;

it('restricts the QGIS page and files to developer accounts', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)
        ->get(QgisData::getUrl())
        ->assertForbidden();

    $this->get(route('admin.qgis-downloads.download', 'workbook'))
        ->assertForbidden();

    $developer = User::factory()->create(['role' => 'developer']);
    $this->actingAs($developer)
        ->get(QgisData::getUrl())
        ->assertOk()
        ->assertSeeText('Data dan Panduan QGIS')
        ->assertSeeText('Workbook dan tutorial QGIS')
        ->assertSee(route('admin.qgis-downloads.download', 'workbook'));

    $this->get(route('admin.qgis-downloads.download', 'workbook'))
        ->assertOk()
        ->assertDownload('WadahNgopi_QGIS.xlsx');
});

it('does not expose QGIS downloads from their former public URLs', function () {
    $this->get('/downloads/WadahNgopi_QGIS.xlsx')->assertNotFound();
    $this->get('/downloads/wadahngopi_kafe_qgis.csv')->assertNotFound();
});
