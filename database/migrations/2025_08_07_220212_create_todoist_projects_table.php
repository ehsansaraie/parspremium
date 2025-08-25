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
        Schema::create('todoist_projects', function (Blueprint $table) {
            $table->id();
            $table->string('todoist_id')->unique(); // ID پروژه در Todoist
            $table->string('name');
            $table->integer('current_task_count')->default(0); // تعداد تسک‌های فعلی
            $table->boolean('is_active')->default(true);
            $table->integer('priority')->default(1); // اولویت پروژه (1-5)
            $table->timestamp('last_task_created_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'current_task_count', 'priority']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('todoist_projects');
    }
};
