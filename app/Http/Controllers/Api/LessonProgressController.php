<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class LessonProgressController extends Controller
{
    /**
     * تعليم الدرس كمكتمل.
     */
    public function complete(
        Request $request,
        Course $course,
        Section $section,
        Lesson $lesson
    ): JsonResponse {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Role Check
        |--------------------------------------------------------------------------
        */

        if ($user->role !== 'student') {
            return response()->json([
                'message' =>
                    'هذا الإجراء متاح للطلاب فقط.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Relationship Checks
        |--------------------------------------------------------------------------
        */

        if (
            (int) $section->course_id !==
            (int) $course->id
        ) {
            return response()->json([
                'message' =>
                    'القسم لا ينتمي إلى هذا الكورس.',
            ], 404);
        }

        if (
            (int) $lesson->section_id !==
            (int) $section->id
        ) {
            return response()->json([
                'message' =>
                    'الدرس لا ينتمي إلى هذا القسم.',
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | Enrollment Check
        |--------------------------------------------------------------------------
        */

        if (
            !$this->isStudentEnrolled(
                $user->id,
                $course->id
            )
        ) {
            return response()->json([
                'message' =>
                    'يجب الاشتراك في الكورس أولًا.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Mark Lesson As Completed
        |--------------------------------------------------------------------------
        */

        $progress = LessonProgress::updateOrCreate(
            [
                'student_id' =>
                    $user->id,

                'lesson_id' =>
                    $lesson->id,
            ],
            [
                'completed_at' =>
                    now(),
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Clear Student My Courses Cache
        |--------------------------------------------------------------------------
        |
        | لأن GET /api/my-courses أصبح يرجع progress الحقيقي،
        | لازم نمسح Cache الطالب بعد إكمال أي درس.
        |
        */

        $this->clearMyCoursesCache(
            $user->id
        );

        /*
        |--------------------------------------------------------------------------
        | Calculate Course Progress
        |--------------------------------------------------------------------------
        */

        $courseProgress =
            $this->calculateCourseProgress(
                $user->id,
                $course
            );

        /*
        |--------------------------------------------------------------------------
        | Response
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'message' =>
                $courseProgress['is_completed']
                    ? 'لقد اجتزت الكورس'
                    : 'تم إكمال الدرس بنجاح.',

            'data' => [
                'lesson_progress' =>
                    $progress,

                'course_progress' =>
                    $courseProgress,
            ],
        ]);
    }

    /**
     * عرض نسبة تقدم الطالب داخل الكورس.
     */
    public function courseProgress(
        Request $request,
        Course $course
    ): JsonResponse {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Role Check
        |--------------------------------------------------------------------------
        */

        if ($user->role !== 'student') {
            return response()->json([
                'message' =>
                    'هذا الإجراء متاح للطلاب فقط.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Enrollment Check
        |--------------------------------------------------------------------------
        */

        if (
            !$this->isStudentEnrolled(
                $user->id,
                $course->id
            )
        ) {
            return response()->json([
                'message' =>
                    'يجب الاشتراك في الكورس أولًا.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Calculate Progress
        |--------------------------------------------------------------------------
        */

        $progress =
            $this->calculateCourseProgress(
                $user->id,
                $course
            );

        /*
        |--------------------------------------------------------------------------
        | Response
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'message' =>
                $progress['is_completed']
                    ? 'لقد اجتزت الكورس'
                    : 'تم جلب تقدم الكورس بنجاح.',

            'data' =>
                $progress,
        ]);
    }

    /**
     * التحقق من اشتراك الطالب في الكورس.
     */
    private function isStudentEnrolled(
        int $studentId,
        int $courseId
    ): bool {
        return CourseEnrollment::query()
            ->where(
                'student_id',
                $studentId
            )
            ->where(
                'course_id',
                $courseId
            )
            ->exists();
    }

    /**
     * حساب تقدم الطالب داخل الكورس.
     */
    private function calculateCourseProgress(
        int $studentId,
        Course $course
    ): array {
        /*
        |--------------------------------------------------------------------------
        | Total Lessons
        |--------------------------------------------------------------------------
        */

        $lessonIds = Lesson::query()
            ->whereHas(
                'section',
                function ($query) use ($course) {
                    $query->where(
                        'course_id',
                        $course->id
                    );
                }
            )
            ->pluck('id');

        $totalLessons =
            $lessonIds->count();

        /*
        |--------------------------------------------------------------------------
        | Completed Lessons
        |--------------------------------------------------------------------------
        */

        $completedLessons =
            $totalLessons > 0
                ? LessonProgress::query()
                    ->where(
                        'student_id',
                        $studentId
                    )
                    ->whereIn(
                        'lesson_id',
                        $lessonIds
                    )
                    ->whereNotNull(
                        'completed_at'
                    )
                    ->count()
                : 0;

        /*
        |--------------------------------------------------------------------------
        | Percentage
        |--------------------------------------------------------------------------
        */

        $percentage =
            $totalLessons > 0
                ? round(
                    (
                        $completedLessons /
                        $totalLessons
                    ) * 100,
                    2
                )
                : 0;

        /*
        |--------------------------------------------------------------------------
        | Completed Course
        |--------------------------------------------------------------------------
        */

        $isCompleted =
            $totalLessons > 0 &&
            $completedLessons >=
                $totalLessons;

        /*
        |--------------------------------------------------------------------------
        | Result
        |--------------------------------------------------------------------------
        */

        return [
            'course_id' =>
                $course->id,

            'total_lessons' =>
                $totalLessons,

            'completed_lessons' =>
                $completedLessons,

            'percentage' =>
                $percentage,

            'is_completed' =>
                $isCompleted,
        ];
    }

    /**
     * مسح Cache كورسات الطالب.
     */
    private function clearMyCoursesCache(
        int $studentId
    ): void {
        Cache::tags([
            'my-courses',
            'student:' . $studentId,
        ])->flush();
    }
}