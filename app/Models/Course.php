<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'title',
        'description',
        'teacher_id',
        'price',
        'status',
    ];

    /**
     * الكورس تابع لقسم واحد.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(
            Category::class,
            'category_id'
        );
    }

    /**
     * الكورس تابع لمعلم واحد.
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'teacher_id'
        );
    }

    /**
     * أقسام / وحدات الكورس.
     */
    public function sections(): HasMany
    {
        return $this->hasMany(
            Section::class
        )->orderBy('sort_order');
    }

    /**
     * أكواد الدخول الخاصة بالكورس.
     */
    public function accessCodes(): HasMany
    {
        return $this->hasMany(
            CourseAccessCode::class
        );
    }

    /**
     * تسجيلات الطلاب في الكورس.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(
            CourseEnrollment::class,
            'course_id'
        );
    }

    /**
     * رسائل المحادثة الخاصة بالكورس.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(
            CourseMessage::class,
            'course_id'
        );
    }
}