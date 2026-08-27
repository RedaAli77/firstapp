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
        Schema::create('lesson_progress', function (Blueprint $table) {
            $table->id();

            // الطالب
            $table->foreignId('student_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // الدرس
            $table->foreignId('lesson_id')
                ->constrained()
                ->cascadeOnDelete();

            // وقت إكمال الدرس
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            // منع تسجيل نفس الدرس أكثر من مرة لنفس الطالب
            $table->unique([
                'student_id',
                'lesson_id',
            ]);

            // تحسين البحث
            $table->index([
                'student_id',
                'completed_at',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lesson_progress');
    }
};