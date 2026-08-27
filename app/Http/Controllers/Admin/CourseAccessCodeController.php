<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseAccessCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CourseAccessCodeController extends Controller
{
    /**
     * عرض أكواد الدخول الخاصة بالكورسات.
     */
    public function index(Request $request)
    {
        $courseId = $request->integer('course_id');

        $status = $request->query('status');

        $page = max(
            1,
            $request->integer('page', 1)
        );

        /*
        |--------------------------------------------------------------------------
        | قائمة الكورسات
        |--------------------------------------------------------------------------
        */

        $courses = Course::query()
            ->orderBy('title')
            ->get([
                'id',
                'title',
            ]);

        $codes = null;

        $selectedCourse = null;

        /*
        |--------------------------------------------------------------------------
        | أكواد الكورس المحدد
        |--------------------------------------------------------------------------
        */

        if ($courseId) {

            $selectedCourse = Course::query()
                ->findOrFail($courseId);

            /*
            |--------------------------------------------------------------------------
            | Cache Version
            |--------------------------------------------------------------------------
            |
            | لكل كورس رقم نسخة خاص بالكاش.
            |
            | عند إنشاء أكواد جديدة نقوم بزيادة هذا الرقم،
            | وبالتالي لا نحتاج إلى Cache::flush().
            |
            */

            $cacheVersionKey =
                "admin_access_codes_version_{$courseId}";

            $cacheVersion = Cache::get(
                $cacheVersionKey,
                1
            );

            /*
            |--------------------------------------------------------------------------
            | Cache Key
            |--------------------------------------------------------------------------
            */

            $cacheKey =
                'admin_access_codes_' .
                md5(
                    json_encode([
                        'course_id' => $courseId,
                        'status' => $status,
                        'page' => $page,
                        'version' => $cacheVersion,
                    ])
                );

            /*
            |--------------------------------------------------------------------------
            | Cache لمدة 10 دقائق
            |--------------------------------------------------------------------------
            */

            $codes = Cache::remember(
                $cacheKey,
                now()->addMinutes(10),
                function () use (
                    $selectedCourse,
                    $status
                ) {

                    $query = $selectedCourse
                        ->accessCodes()
                        ->with([
                            'usedBy:id,name,phone',
                        ])
                        ->latest();

                    /*
                    |--------------------------------------------------------------------------
                    | فلترة الأكواد
                    |--------------------------------------------------------------------------
                    */

                    if ($status === 'used') {
                        $query->where(
                            'is_used',
                            true
                        );
                    }

                    if ($status === 'unused') {
                        $query->where(
                            'is_used',
                            false
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Pagination
                    |--------------------------------------------------------------------------
                    */

                    return $query
                        ->paginate(20)
                        ->withQueryString();
                }
            );
        }

        /*
        |--------------------------------------------------------------------------
        | View
        |--------------------------------------------------------------------------
        */

        return view(
            'admin.access-codes.index',
            compact(
                'courses',
                'codes',
                'selectedCourse',
                'courseId',
                'status'
            )
        );
    }

    /**
     * إنشاء أكواد دخول جديدة.
     */
    public function store(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | Validation
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'course_id' => [
                'required',
                'integer',
                'exists:courses,id',
            ],

            'count' => [
                'required',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Course
        |--------------------------------------------------------------------------
        */

        $course = Course::query()
            ->findOrFail(
                $validated['course_id']
            );

        /*
        |--------------------------------------------------------------------------
        | إنشاء الأكواد داخل Transaction
        |--------------------------------------------------------------------------
        */

        DB::transaction(
            function () use (
                $course,
                $validated
            ) {

                for (
                    $i = 0;
                    $i < $validated['count'];
                    $i++
                ) {

                    /*
                    |--------------------------------------------------------------------------
                    | إنشاء كود فريد
                    |--------------------------------------------------------------------------
                    */

                    do {

                        $code = strtoupper(
                            Str::random(12)
                        );

                    } while (
                        CourseAccessCode::query()
                            ->where(
                                'code',
                                $code
                            )
                            ->exists()
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | حفظ الكود
                    |--------------------------------------------------------------------------
                    */

                    CourseAccessCode::query()
                        ->create([
                            'course_id' =>
                                $course->id,

                            'code' =>
                                $code,

                            'is_used' =>
                                false,
                        ]);
                }
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Invalidate Access Codes Cache
        |--------------------------------------------------------------------------
        |
        | لا نستخدم Cache::flush()
        | لأنه يمسح كاش التطبيق بالكامل.
        |
        | نرفع فقط نسخة كاش أكواد هذا الكورس.
        |
        */

        $cacheVersionKey =
            "admin_access_codes_version_{$course->id}";

        if (!Cache::has($cacheVersionKey)) {

            Cache::forever(
                $cacheVersionKey,
                2
            );

        } else {

            Cache::increment(
                $cacheVersionKey
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Redirect
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route(
                'admin.access-codes.index',
                [
                    'course_id' =>
                        $course->id,
                ]
            )
            ->with(
                'success',
                'تم إنشاء أكواد الدخول بنجاح.'
            );
    }
}