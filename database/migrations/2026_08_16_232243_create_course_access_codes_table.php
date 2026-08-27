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
        Schema::create('course_access_codes', function (Blueprint $table) {
            $table->id();

            // الكورس الذي ينتمي إليه الكود
            $table->foreignId('course_id')
                ->constrained()
                ->cascadeOnDelete();

            // الكود نفسه
            $table->string('code', 64)->unique();

            // هل تم استخدام الكود؟
            $table->boolean('is_used')->default(false);

            // المستخدم الذي استخدم الكود
            $table->foreignId('used_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // وقت استخدام الكود
            $table->timestamp('used_at')->nullable();

            $table->timestamps();

            $table->index([
                'course_id',
                'is_used',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_access_codes');
    }
};