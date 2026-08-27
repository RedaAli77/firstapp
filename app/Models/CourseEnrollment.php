<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseEnrollment extends Model
{
    protected $fillable = [
        'student_id',
        'course_id',
        'access_code_id',
        'enrolled_at',
    ];

    protected function casts(): array
    {
        return [
            'enrolled_at' => 'datetime',
        ];
    }

    /**
     * الاشتراك تابع لطالب واحد.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'student_id'
        );
    }

    /**
     * الاشتراك تابع لكورس واحد.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(
            Course::class
        );
    }

    /**
     * كود الدخول المستخدم في الاشتراك.
     */
    public function accessCode(): BelongsTo
    {
        return $this->belongsTo(
            CourseAccessCode::class,
            'access_code_id'
        );
    }
}