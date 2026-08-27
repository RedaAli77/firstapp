<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseAccessCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class CourseAccessCodeController extends Controller
{
    public function store(
        Request $request,
        Course $course
    ): JsonResponse {

        $validator = Validator::make($request->all(), [
            'count' => [
                'required',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'البيانات غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $count = (int) $request->input('count');

        try {

            $createdCodes = DB::transaction(
                function () use ($course, $count) {

                    $codes = [];

                    for ($i = 0; $i < $count; $i++) {

                        do {
                            $code = strtoupper(
                                Str::random(12)
                            );
                        } while (
                            CourseAccessCode::query()
                                ->where('code', $code)
                                ->exists()
                        );

                        $accessCode = CourseAccessCode::create([
                            'course_id' => $course->id,
                            'code' => $code,
                            'is_used' => false,
                        ]);

                        $codes[] = [
                            'id' => $accessCode->id,
                            'code' => $accessCode->code,
                        ];
                    }

                    return $codes;
                }
            );

            $this->clearCourseCodesCache(
                $course->id
            );

            return response()->json([
                'message' => 'تم إنشاء أكواد الدخول بنجاح.',
                'count' => count($createdCodes),
                'data' => $createdCodes,
            ], 201);

        } catch (Throwable $exception) {

            report($exception);

            return response()->json([
                'message' => 'حدث خطأ أثناء إنشاء أكواد الدخول.',
                'error' => config('app.debug')
                    ? $exception->getMessage()
                    : null,
            ], 500);
        }
    }

    public function index(
        Request $request,
        Course $course
    ): JsonResponse {

        $validator = Validator::make($request->all(), [
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'status' => [
                'nullable',
                'in:used,unused',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات الفلترة غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $perPage = (int) $request->input(
            'per_page',
            20
        );

        $page = (int) $request->input(
            'page',
            1
        );

        $status = $request->input('status');

        $cacheKey =
            'course:' .
            $course->id .
            ':access-codes:' .
            md5(json_encode([
                'per_page' => $perPage,
                'page' => $page,
                'status' => $status,
            ]));

        $codes = Cache::tags([
            'course-access-codes',
            'course:' . $course->id,
        ])->remember(
            $cacheKey,
            now()->addMinutes(10),
            function () use (
                $course,
                $perPage,
                $status
            ) {

                $query = $course
                    ->accessCodes()
                    ->latest();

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

                return $query
                    ->paginate($perPage)
                    ->withQueryString();
            }
        );

        return response()->json([
            'message' => 'تم جلب أكواد الدخول بنجاح.',
            'data' => $codes,
        ]);
    }

    private function clearCourseCodesCache(
        int $courseId
    ): void {

        Cache::tags([
            'course-access-codes',
            'course:' . $courseId,
        ])->flush();
    }
}