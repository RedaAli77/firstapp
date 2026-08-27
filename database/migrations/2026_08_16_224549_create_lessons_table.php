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
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();

            // القسم الذي ينتمي إليه الدرس
            $table->foreignId('section_id')
                ->constrained()
                ->cascadeOnDelete();

            // عنوان الدرس
            $table->string('title', 255);

            // وصف اختياري للدرس
            $table->text('description')->nullable();

            // ترتيب الدرس داخل القسم
            $table->unsignedInteger('sort_order')->default(0);

            // نوع محتوى الدرس
            $table->enum('type', [
                'video',
                'text',
            ])->default('video');

            // رابط/مسار الفيديو سنستخدمه لاحقًا
            $table->string('video_path')->nullable();

            // مدة الفيديو بالثواني
            $table->unsignedInteger('duration_seconds')->nullable();

            $table->timestamps();

            $table->index([
                'section_id',
                'sort_order',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lessons');
    }
};