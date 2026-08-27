<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherCourseStudentController extends Controller
{
    public function index(
        Request $request,
        Course $course
    ): JsonResponse {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Authorization
        |--------------------------------------------------------------------------
        */

        if ($course->teacher_id !== $user->id) {
            return response()->json([
                'message' => 'ليس لديك صلاحية عرض طلاب هذا الكورس.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Pagination
        |--------------------------------------------------------------------------
        */

        $perPage = min(
            max(
                (int) $request->input('per_page', 15),
                1
            ),
            50
        );

        /*
        |--------------------------------------------------------------------------
        | Course Lessons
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

        $totalLessons = $lessonIds->count();

        /*
        |--------------------------------------------------------------------------
        | Students
        |--------------------------------------------------------------------------
        */

        $students = $course->enrollments()
            ->with([
                'student:id,name,phone',
            ])
            ->orderByDesc('enrolled_at')
            ->paginate($perPage);

        /*
        |--------------------------------------------------------------------------
        | Progress
        |--------------------------------------------------------------------------
        */

        $studentIds = $students
            ->getCollection()
            ->pluck('student_id');

        $completedByStudent = collect();

        if (
            $lessonIds->isNotEmpty() &&
            $studentIds->isNotEmpty()
        ) {
            $completedByStudent = LessonProgress::query()
                ->whereIn(
                    'student_id',
                    $studentIds
                )
                ->whereIn(
                    'lesson_id',
                    $lessonIds
                )
                ->whereNotNull(
                    'completed_at'
                )
                ->selectRaw(
                    'student_id, COUNT(*) as completed_lessons'
                )
                ->groupBy(
                    'student_id'
                )
                ->pluck(
                    'completed_lessons',
                    'student_id'
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Attach Progress To Each Student
        |--------------------------------------------------------------------------
        */

        $students->getCollection()->transform(
            function ($enrollment) use (
                $completedByStudent,
                $totalLessons
            ) {
                $completedLessons = (int) (
                    $completedByStudent[
                        $enrollment->student_id
                    ] ?? 0
                );

                $percentage = $totalLessons > 0
                    ? round(
                        (
                            $completedLessons /
                            $totalLessons
                        ) * 100,
                        2
                    )
                    : 0;

                $isCompleted =
                    $totalLessons > 0 &&
                    $completedLessons >= $totalLessons;

                $enrollment->setAttribute(
                    'progress',
                    [
                        'total_lessons' =>
                            $totalLessons,

                        'completed_lessons' =>
                            $completedLessons,

                        'percentage' =>
                            $percentage,

                        'is_completed' =>
                            $isCompleted,
                    ]
                );

                return $enrollment;
            }
        );

        return response()->json([
            'message' =>
                'تم جلب طلاب الكورس وتقدمهم بنجاح.',

            'data' =>
                $students,
        ]);
    }
}