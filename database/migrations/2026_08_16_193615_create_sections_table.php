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
        Schema::create('sections', function (Blueprint $table) {
            $table->id();

            // الدورة التي ينتمي إليها القسم
            $table->foreignId('course_id')
                ->constrained()
                ->cascadeOnDelete();

            // اسم القسم
            $table->string('title', 255);

            // ترتيب القسم داخل الدورة
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            // تحسين البحث والترتيب
            $table->index(['course_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sections');
    }
};