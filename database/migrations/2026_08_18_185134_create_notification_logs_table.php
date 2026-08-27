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
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();

            // الأدمن الذي أرسل الإشعار
            $table->foreignId('admin_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // المستخدم المستهدف - ممكن يكون null إذا الإشعار جماعي
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // نوع الجمهور المستهدف
            $table->string('target_type', 30);

            // عنوان الإشعار
            $table->string('title');

            // محتوى الإشعار
            $table->text('body');

            // عدد الأجهزة التي حاولنا الإرسال لها
            $table->unsignedInteger('devices_count')->default(0);

            // عدد الإرسالات الناجحة
            $table->unsignedInteger('successful_count')->default(0);

            // عدد الإرسالات الفاشلة
            $table->unsignedInteger('failed_count')->default(0);

            // وقت الإرسال
            $table->timestamp('sent_at')->nullable();

            $table->timestamps();

            $table->index('target_type');
            $table->index('sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};