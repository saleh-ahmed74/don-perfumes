<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->string('brand_name')->nullable();
            $table->unsignedSmallInteger('variant_volume_ml')->nullable();
            $table->string('variant_format')->nullable();
            $table->string('variant_sku')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn(['brand_name', 'variant_volume_ml', 'variant_format', 'variant_sku']);
        });
    }
};
