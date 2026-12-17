<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'price_per_kg')) {
                $table->unsignedBigInteger('price_per_kg')->nullable()->after('price_per_bal');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            if (Schema::hasColumn('products', 'price_per_kg')) {
                $table->dropColumn('price_per_kg');
            }
        });
    }
};
