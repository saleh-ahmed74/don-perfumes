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
        Schema::table('products', function (Blueprint $table): void {
            $table->string('short_description_en', 500)->nullable();
            $table->text('description_en')->nullable();
            $table->string('image_alt_en')->nullable();
        });
        Schema::table('product_variants', function (Blueprint $table): void {
            $table->string('label_en')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table): void {
            $table->dropColumn('label_en');
        });
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['short_description_en', 'description_en', 'image_alt_en']);
        });
    }
};
