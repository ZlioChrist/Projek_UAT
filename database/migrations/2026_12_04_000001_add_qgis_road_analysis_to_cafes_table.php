<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cafes', function (Blueprint $table) {
            $table->string('qgis_nearest_road_name')->nullable();
            $table->decimal('qgis_nearest_road_distance_meters', 10, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cafes', function (Blueprint $table) {
            $table->dropColumn([
                'qgis_nearest_road_name',
                'qgis_nearest_road_distance_meters',
            ]);
        });
    }
};