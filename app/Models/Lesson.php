<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lesson extends Model
{
    protected $fillable = [
        'section_id',
        'title',
        'description',
        'sort_order',
        'type',
        'video_path',
        'duration_seconds',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'duration_seconds' => 'integer',
        ];
    }

    /**
     * الدرس تابع لقسم واحد.
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }
}