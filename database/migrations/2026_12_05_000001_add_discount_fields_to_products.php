<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->decimal('discount_percent', 5, 2)->nullable()->after('price');
            $table->dateTime('discount_starts_at')->nullable()->after('discount_percent');
            $table->dateTime('discount_ends_at')->nullable()->after('discount_starts_at');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['discount_percent', 'discount_starts_at', 'discount_ends_at']);
        });
    }
};
