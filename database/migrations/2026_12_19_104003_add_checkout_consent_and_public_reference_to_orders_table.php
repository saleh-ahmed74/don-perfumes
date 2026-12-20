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
        Schema::table('orders', function (Blueprint $table) {
            $table->string('public_token_hash', 64)->nullable()->unique();
            $table->string('consent_version')->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->foreignId('delivery_area_id')->nullable()->constrained()->nullOnDelete();
            $table->string('delivery_area_name')->nullable();
            $table->string('payment_destination')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['delivery_area_id']);
            $table->dropUnique(['public_token_hash']);
            $table->dropColumn(['public_token_hash', 'consent_version', 'consented_at', 'delivery_area_id', 'delivery_area_name', 'payment_destination']);
        });
    }
};
