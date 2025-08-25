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
        Schema::create('operator_product_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('todoist_operator_id')->constrained('todoist_operators')->onDelete('cascade');
            $table->foreignId('product_variant_id')->constrained('product_variants')->onDelete('cascade');
            $table->boolean('is_active')->default(true);
            $table->integer('priority')->default(1); // اولویت اپراتور برای این محصول
            $table->timestamps();

            $table->unique(['todoist_operator_id', 'product_variant_id'], 'op_assignments_unique');
            $table->index(['product_variant_id', 'is_active', 'priority'], 'op_assignments_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('operator_product_assignments');
    }
};
