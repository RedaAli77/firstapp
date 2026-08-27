<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseAccessCode extends Model
{
    protected $fillable = [
        'course_id',
        'code',
        'is_used',
        'used_by',
        'used_at',
    ];

    protected function casts(): array
    {
        return [
            'is_used' => 'boolean',
            'used_at' => 'datetime',
        ];
    }

    /**
     * الكود تابع لكورس واحد.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * المستخدم الذي استخدم الكود.
     */
    public function usedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'used_by'
        );
    }
}