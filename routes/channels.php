<?php

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel(
    'course.{courseId}',
    function (
        User $user,
        int $courseId
    ) {
        $course = Course::find(
            $courseId
        );

        if (!$course) {
            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | مدرس الكورس
        |--------------------------------------------------------------------------
        */

        if (
            $user->role === 'teacher' &&
            $course->teacher_id === $user->id
        ) {
            return true;
        }

        /*
        |--------------------------------------------------------------------------
        | الطالب المسجل في الكورس
        |--------------------------------------------------------------------------
        */

        if ($user->role === 'student') {
            return CourseEnrollment::query()
                ->where(
                    'student_id',
                    $user->id
                )
                ->where(
                    'course_id',
                    $courseId
                )
                ->exists();
        }

        return false;
    }
);