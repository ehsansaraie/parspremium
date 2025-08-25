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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sazito_id')->unique(); // ID محصول در سازیتو
            $table->string('name');
            $table->string('sku')->nullable(); // SKU محصول (nullable چون از Sazito میاد)
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->nullable(); // nullable چون از Sazito میاد
            $table->string('product_type')->nullable(); // نوع محصول
            $table->boolean('enabled')->default(true);
            $table->json('metadata')->nullable(); // سایر اطلاعات اضافی
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->index(['sku', 'enabled']);
            $table->index('last_synced_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
