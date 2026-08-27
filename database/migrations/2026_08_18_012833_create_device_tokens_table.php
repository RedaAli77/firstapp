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
        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id();

            // صاحب الجهاز
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            // FCM / APNs token
            $table->text('token');

            // نوع الجهاز
            $table->string('platform', 20)->nullable();

            // اسم اختياري للجهاز
            $table->string('device_name')->nullable();

            // آخر وقت تم استخدام هذا التوكن
            $table->timestamp('last_used_at')->nullable();

            $table->timestamps();

            // منع تكرار نفس Token
            $table->unique('token');

            // تحسين البحث عن أجهزة المستخدم
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_tokens');
    }
};