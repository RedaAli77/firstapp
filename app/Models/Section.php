<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    /**
     * الحقول المسموح بتعبئتها.
     */
    protected $fillable = [
        'course_id',
        'title',
        'sort_order',
    ];

    /**
     * تحويل أنواع البيانات.
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * القسم تابع لدورة واحدة.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * القسم يحتوي على عدة دروس.
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)
            ->orderBy('sort_order');
    }
}