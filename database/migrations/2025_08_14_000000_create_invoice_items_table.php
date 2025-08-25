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
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->onDelete('cascade');

            // Product information
            $table->string('product_name');
            $table->string('variant_name')->nullable();
            $table->string('sku');
            $table->integer('quantity')->default(1);

            // Pricing information
            $table->bigInteger('unit_price'); // Price per item
            $table->bigInteger('total_price'); // Total price for all items
            $table->bigInteger('raw_price')->default(0); // Original price before discount
            $table->bigInteger('total_raw_price')->default(0); // Total original price
            $table->bigInteger('discount_amount')->default(0); // Discount amount
            $table->decimal('discount_percentage', 5, 2)->default(0); // Discount percentage

            // Additional information
            $table->json('variant_attributes')->nullable(); // Store variant attributes
            $table->json('form_attributes')->nullable(); // Store form attributes
            $table->string('image_url')->nullable();
            $table->string('status')->default('active');
            $table->text('notes')->nullable();

            $table->timestamps();

            // Indexes for better performance
            $table->index(['order_id', 'product_id']);
            $table->index('sku');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
