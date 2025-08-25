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
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->string('sazito_variant_id')->unique(); // ID variant در سازیتو
            $table->string('sku')->unique(); // SKU محصول
            $table->decimal('price', 10, 2);
            $table->integer('stock_number')->default(0);
            $table->boolean('is_stock_managed')->default(false);
            $table->boolean('enabled')->default(true);
            $table->integer('sort_index')->default(0);
            $table->json('attributes')->nullable(); // ویژگی‌های variant مثل مدت اشتراک
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->index(['sku', 'enabled']);
            $table->index(['product_id', 'enabled']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
