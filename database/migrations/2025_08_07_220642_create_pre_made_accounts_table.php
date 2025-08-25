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
        Schema::create('pre_made_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained('product_variants')->onDelete('cascade');
            $table->string('username');
            $table->string('password');
            $table->text('description')->nullable();
            $table->integer('max_usage_count'); // حداکثر تعداد استفاده
            $table->integer('current_usage_count')->default(0); // تعداد استفاده فعلی
            $table->date('expires_at')->nullable(); // تاریخ انقضا
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->index(['product_variant_id', 'is_active']);
            $table->index(['expires_at', 'is_active']);
            $table->index('current_usage_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pre_made_accounts');
    }
};
