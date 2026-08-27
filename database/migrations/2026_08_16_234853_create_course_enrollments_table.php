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
        Schema::create('course_enrollments', function (Blueprint $table) {
            $table->id();

            // الطالب
            $table->foreignId('student_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // الكورس
            $table->foreignId('course_id')
                ->constrained()
                ->cascadeOnDelete();

            // كود الدخول المستخدم
            $table->foreignId('access_code_id')
                ->nullable()
                ->constrained('course_access_codes')
                ->nullOnDelete();

            // وقت الاشتراك
            $table->timestamp('enrolled_at')->useCurrent();

            $table->timestamps();

            // الطالب لا يدخل نفس الكورس أكثر من مرة
            $table->unique([
                'student_id',
                'course_id',
            ]);

            // تحسين البحث
            $table->index([
                'course_id',
                'student_id',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_enrollments');
    }
};