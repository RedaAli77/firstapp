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
        Schema::create('courses', function (Blueprint $table) {
            $table->id();

            // عنوان الدورة
            $table->string('title');

            // وصف الدورة
            $table->text('description')->nullable();

            // المدرس المسؤول عن الدورة
            $table->foreignId('teacher_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // سعر الدورة
            $table->decimal('price', 10, 2)->default(0);

            // حالة الدورة
            $table->enum('status', [
                'draft',
                'published',
                'archived',
            ])->default('draft');

            $table->timestamps();

            // فهرس لتحسين البحث حسب المدرس
            $table->index('teacher_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};