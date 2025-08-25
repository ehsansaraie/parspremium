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
        Schema::create('todoist_operators', function (Blueprint $table) {
            $table->id();
            $table->string('todoist_id')->unique(); // ID کاربر در Todoist
            $table->string('name');
            $table->string('email')->unique();
            $table->boolean('is_active')->default(true);
            $table->integer('current_task_count')->default(0); // تعداد تسک‌های فعلی
            $table->timestamp('last_assigned_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'current_task_count']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('todoist_operators');
    }
};
