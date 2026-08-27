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
        Schema::create('course_messages', function (Blueprint $table) {
            $table->id();

            // الكورس الذي تنتمي له الرسالة
            $table->foreignId('course_id')
                ->constrained()
                ->cascadeOnDelete();

            // مرسل الرسالة
            $table->foreignId('sender_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // نص الرسالة
            $table->text('message');

            // وقت الإرسال
            $table->timestamp('sent_at')->useCurrent();

            $table->timestamps();

            // لتحسين جلب الرسائل حسب الكورس والوقت
            $table->index([
                'course_id',
                'sent_at',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_messages');
    }
};