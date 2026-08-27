<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CourseAccessCode;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class CourseEnrollmentController extends Controller
{
    /**
     * تسجيل الطالب في الكورس باستخدام كود دخول.
     */
    public function enroll(Request $request): JsonResponse
    {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Role Check
        |--------------------------------------------------------------------------
        */

        if ($user->role !== 'student') {
            return response()->json([
                'message' => 'هذا الإجراء متاح للطلاب فقط.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Validation
        |--------------------------------------------------------------------------
        */

        $validator = Validator::make($request->all(), [
            'code' => [
                'required',
                'string',
                'max:64',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $code = trim(
            (string) $request->input('code')
        );

        if ($code === '') {
            return response()->json([
                'message' => 'كود الدخول غير صحيح.',
            ], 422);
        }

        try {
            $enrollment = DB::transaction(
                function () use ($code, $user) {

                    /*
                    |--------------------------------------------------------------------------
                    | Lock Access Code
                    |--------------------------------------------------------------------------
                    */

                    $accessCode = CourseAccessCode::query()
                        ->where('code', $code)
                        ->lockForUpdate()
                        ->first();

                    if (!$accessCode) {
                        abort(
                            422,
                            'كود الدخول غير صحيح.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Check If Used
                    |--------------------------------------------------------------------------
                    */

                    if ($accessCode->is_used) {
                        abort(
                            422,
                            'تم استخدام كود الدخول مسبقًا.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Check Existing Enrollment
                    |--------------------------------------------------------------------------
                    */

                    $alreadyEnrolled = CourseEnrollment::query()
                        ->where(
                            'student_id',
                            $user->id
                        )
                        ->where(
                            'course_id',
                            $accessCode->course_id
                        )
                        ->exists();

                    if ($alreadyEnrolled) {
                        abort(
                            422,
                            'أنت مشترك في هذا الكورس بالفعل.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Create Enrollment
                    |--------------------------------------------------------------------------
                    */

                    $enrollment = CourseEnrollment::create([
                        'student_id' => $user->id,
                        'course_id' => $accessCode->course_id,
                        'access_code_id' => $accessCode->id,
                        'enrolled_at' => now(),
                    ]);

                    /*
                    |--------------------------------------------------------------------------
                    | Mark Code As Used
                    |--------------------------------------------------------------------------
                    */

                    $accessCode->update([
                        'is_used' => true,
                        'used_by' => $user->id,
                        'used_at' => now(),
                    ]);

                    return $enrollment;
                }
            );

            /*
            |--------------------------------------------------------------------------
            | Clear Student Courses Cache
            |--------------------------------------------------------------------------
            */

            $this->clearMyCoursesCache(
                $user->id
            );

            /*
            |--------------------------------------------------------------------------
            | Load Relations
            |--------------------------------------------------------------------------
            */

            $enrollment->load([
                'course:id,title,teacher_id,status',
                'accessCode:id,course_id,is_used,used_by,used_at',
            ]);

            return response()->json([
                'message' => 'تم الاشتراك في الكورس بنجاح.',
                'data' => $enrollment,
            ], 201);

        } catch (HttpException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], $exception->getStatusCode());

        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'حدث خطأ أثناء الاشتراك في الكورس.',
                'error' => config('app.debug')
                    ? $exception->getMessage()
                    : null,
            ], 500);
        }
    }

    /**
     * عرض الكورسات المشترك بها الطالب الحالي.
     */
    public function myCourses(Request $request): JsonResponse
    {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Role Check
        |--------------------------------------------------------------------------
        */

        if ($user->role !== 'student') {
            return response()->json([
                'message' => 'هذا الإجراء متاح للطلاب فقط.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Pagination Validation
        |--------------------------------------------------------------------------
        */

        $validator = Validator::make($request->all(), [
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:50',
            ],

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات Pagination غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $perPage = (int) $request->input(
            'per_page',
            10
        );

        $page = (int) $request->input(
            'page',
            1
        );

        /*
        |--------------------------------------------------------------------------
        | Cache Key
        |--------------------------------------------------------------------------
        */

        $cacheKey =
            'student:' .
            $user->id .
            ':my-courses:' .
            md5(json_encode([
                'per_page' => $perPage,
                'page' => $page,
            ]));

        /*
        |--------------------------------------------------------------------------
        | Cache لمدة 10 دقائق
        |--------------------------------------------------------------------------
        */

        $enrollments = Cache::tags([
            'my-courses',
            'student:' . $user->id,
        ])->remember(
            $cacheKey,
            now()->addMinutes(10),
            function () use (
                $user,
                $perPage
            ) {
                $paginator = CourseEnrollment::query()
                    ->where(
                        'student_id',
                        $user->id
                    )
                    ->with([
                        'course:id,title,description,teacher_id,price,status',
                        'course.teacher:id,name',
                    ])
                    ->latest('enrolled_at')
                    ->paginate($perPage)
                    ->withQueryString();

                /*
                |--------------------------------------------------------------------------
                | Add Real Course Progress
                |--------------------------------------------------------------------------
                */

                $paginator->getCollection()
                    ->transform(
                        function ($enrollment) use ($user) {

                            $course = $enrollment->course;

                            if (!$course) {
                                $enrollment->setAttribute(
                                    'progress',
                                    [
                                        'total_lessons' => 0,
                                        'completed_lessons' => 0,
                                        'percentage' => 0,
                                        'is_completed' => false,
                                    ]
                                );

                                return $enrollment;
                            }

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
                                            $user->id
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

                            $isCompleted =
                                $totalLessons > 0 &&
                                $completedLessons >=
                                    $totalLessons;

                            /*
                            |--------------------------------------------------------------------------
                            | Add Progress To Enrollment
                            |--------------------------------------------------------------------------
                            */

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

                return $paginator;
            }
        );

        return response()->json([
            'message' =>
                'تم جلب الكورسات المشترك بها بنجاح.',

            'data' => $enrollments,
        ]);
    }

    /**
     * حذف Cache كورسات الطالب.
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