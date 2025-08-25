<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Make product_variant_id nullable to allow storing orders with invalid SKUs
            $table->foreignId('product_variant_id')->nullable()->change();

            // Add new status for orders with invalid SKU
            $table->enum('status', [
                'pending',      // در انتظار پردازش
                'processing',   // در حال پردازش
                'ready',        // آماده
                'delivered',    // تحویل شده
                'cancelled',    // لغو شده
                'invalid_sku'   // SKU نامعتبر - نیاز به بررسی دستی
            ])->default('pending')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Revert product_variant_id to not nullable
            $table->foreignId('product_variant_id')->nullable(false)->change();

            // Revert status enum to original values
            $table->enum('status', [
                'pending',      // در انتظار پردازش
                'processing',   // در حال پردازش
                'ready',        // آماده
                'delivered',    // تحویل شده
                'cancelled'     // لغو شده
            ])->default('pending')->change();
        });
    }
};
