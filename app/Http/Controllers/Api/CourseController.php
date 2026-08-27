<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

class CourseController extends Controller
{
    /**
     * عرض جميع الكورسات المنشورة.
     *
     * يدعم:
     * - Pagination
     * - Search
     * - Filter by teacher
     * - Filter by price
     * - Cache لمدة 10 دقائق
     */
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            'teacher_id' => [
                'nullable',
                'integer',
                'exists:users,id',
            ],

            'min_price' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'max_price' => [
                'nullable',
                'numeric',
                'min:0',
                'gte:min_price',
            ],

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
                'message' => 'بيانات البحث أو الفلترة غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $search = trim(
            (string) $request->input('search', '')
        );

        $teacherId = $request->input('teacher_id');
        $minPrice = $request->input('min_price');
        $maxPrice = $request->input('max_price');

        $perPage = (int) $request->input(
            'per_page',
            10
        );

        $page = (int) $request->input(
            'page',
            1
        );

        $cacheKey = 'courses:published:' . md5(
            json_encode([
                'search' => $search,
                'teacher_id' => $teacherId,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'per_page' => $perPage,
                'page' => $page,
            ])
        );

        $courses = Cache::tags([
            'courses',
        ])->remember(
            $cacheKey,
            now()->addMinutes(10),
            function () use (
                $search,
                $teacherId,
                $minPrice,
                $maxPrice,
                $perPage
            ) {
                $query = Course::query()
                    ->where(
                        'status',
                        'published'
                    )
                    ->with([
                        'teacher:id,name',
                        'category:id,name',
                    ]);

                if ($search !== '') {
                    $query->where(
                        function ($query) use ($search) {
                            $query
                                ->where(
                                    'title',
                                    'like',
                                    '%' . $search . '%'
                                )
                                ->orWhere(
                                    'description',
                                    'like',
                                    '%' . $search . '%'
                                );
                        }
                    );
                }

                if ($teacherId !== null) {
                    $query->where(
                        'teacher_id',
                        $teacherId
                    );
                }

                if ($minPrice !== null) {
                    $query->where(
                        'price',
                        '>=',
                        $minPrice
                    );
                }

                if ($maxPrice !== null) {
                    $query->where(
                        'price',
                        '<=',
                        $maxPrice
                    );
                }

                return $query
                    ->latest()
                    ->paginate($perPage)
                    ->withQueryString();
            }
        );

        return response()->json([
            'message' => 'تم جلب الدورات بنجاح.',
            'data' => $courses,
        ]);
    }

    /**
     * عرض كورسات المدرس الحالي.
     *
     * المدرس لا يحتاج إلى كود دخول.
     */
    public function myCourses(Request $request): JsonResponse
    {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Spatie Role Check
        |--------------------------------------------------------------------------
        */

        if (
            !$user ||
            !$user->hasRole('teacher')
        ) {
            return response()->json([
                'message' => 'هذا الإجراء متاح للمعلمين فقط.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            'status' => [
                'nullable',
                'in:draft,published,inactive',
            ],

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
                'message' => 'بيانات البحث غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $search = trim(
            (string) $request->input('search', '')
        );

        $status = $request->input('status');

        $perPage = (int) $request->input(
            'per_page',
            10
        );

        $page = (int) $request->input(
            'page',
            1
        );

        $cacheKey =
            'teacher:courses:' .
            $user->id .
            ':' .
            md5(
                json_encode([
                    'search' => $search,
                    'status' => $status,
                    'per_page' => $perPage,
                    'page' => $page,
                ])
            );

        $courses = Cache::tags([
            'courses',
            'teacher:' . $user->id,
        ])->remember(
            $cacheKey,
            now()->addMinutes(10),
            function () use (
                $user,
                $search,
                $status,
                $perPage
            ) {
                $query = Course::query()
                    ->where(
                        'teacher_id',
                        $user->id
                    )
                    ->with([
                        'teacher:id,name',
                        'category:id,name',
                    ]);

                if ($search !== '') {
                    $query->where(
                        function ($query) use ($search) {
                            $query
                                ->where(
                                    'title',
                                    'like',
                                    '%' . $search . '%'
                                )
                                ->orWhere(
                                    'description',
                                    'like',
                                    '%' . $search . '%'
                                );
                        }
                    );
                }

                if ($status !== null) {
                    $query->where(
                        'status',
                        $status
                    );
                }

                return $query
                    ->latest()
                    ->paginate($perPage)
                    ->withQueryString();
            }
        );

        return response()->json([
            'message' => 'تم جلب كورسات المدرس بنجاح.',
            'data' => $courses,
        ]);
    }

    /**
     * إنشاء كورس جديد بواسطة المدرس.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Spatie Role Check
        |--------------------------------------------------------------------------
        */

        if (
            !$user ||
            !$user->hasRole('teacher')
        ) {
            return response()->json([
                'message' => 'هذا الإجراء متاح للمعلمين فقط.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'category_id' => [
                'nullable',
                'integer',
                'exists:categories,id',
            ],

            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'price' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات الدورة غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $course = Course::create([
            'category_id' => $request->input(
                'category_id'
            ),

            'title' => $request->title,

            'description' =>
                $request->description,

            'teacher_id' =>
                $user->id,

            'price' =>
                $request->price,

            'status' =>
                'draft',
        ]);

        $this->clearCoursesCache(
            $user->id
        );

        $course->load([
            'teacher:id,name',
            'category:id,name',
        ]);

        return response()->json([
            'message' => 'تم إنشاء الدورة بنجاح.',
            'data' => $course,
        ], 201);
    }

    /**
     * تعديل كورس بواسطة المدرس صاحب الكورس.
     */
    public function update(
        Request $request,
        Course $course
    ): JsonResponse {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Spatie Role Check
        |--------------------------------------------------------------------------
        */

        if (
            !$user ||
            !$user->hasRole('teacher')
        ) {
            return response()->json([
                'message' => 'هذا الإجراء متاح للمعلمين فقط.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Ownership Check
        |--------------------------------------------------------------------------
        */

        if (
            (int) $course->teacher_id
            !==
            (int) $user->id
        ) {
            return response()->json([
                'message' => 'ليس لديك صلاحية تعديل هذه الدورة.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'category_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:categories,id',
            ],

            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
                'max:5000',
            ],

            'price' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات الدورة غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $course->update(
            $request->only([
                'category_id',
                'title',
                'description',
                'price',
            ])
        );

        $this->clearCoursesCache(
            $user->id
        );

        $course->load([
            'teacher:id,name',
            'category:id,name',
        ]);

        return response()->json([
            'message' => 'تم تعديل الدورة بنجاح.',
            'data' => $course,
        ]);
    }

    /**
     * حذف كورس بواسطة المدرس صاحب الكورس.
     */
    public function destroy(
        Request $request,
        Course $course
    ): JsonResponse {
        $user = $request->user();

        if (
            !$user ||
            !$user->hasRole('teacher')
        ) {
            return response()->json([
                'message' => 'هذا الإجراء متاح للمعلمين فقط.',
            ], 403);
        }

        if (
            (int) $course->teacher_id
            !==
            (int) $user->id
        ) {
            return response()->json([
                'message' => 'ليس لديك صلاحية حذف هذه الدورة.',
            ], 403);
        }

        $course->delete();

        $this->clearCoursesCache(
            $user->id
        );

        return response()->json([
            'message' => 'تم حذف الدورة بنجاح.',
        ]);
    }

    /**
     * نشر الكورس بواسطة المدرس صاحب الكورس.
     */
    public function publish(
        Request $request,
        Course $course
    ): JsonResponse {
        $user = $request->user();

        if (
            !$user ||
            !$user->hasRole('teacher')
        ) {
            return response()->json([
                'message' => 'هذا الإجراء متاح للمعلمين فقط.',
            ], 403);
        }

        if (
            (int) $course->teacher_id
            !==
            (int) $user->id
        ) {
            return response()->json([
                'message' => 'ليس لديك صلاحية نشر هذه الدورة.',
            ], 403);
        }

        if (
            $course->status === 'published'
        ) {
            return response()->json([
                'message' => 'الدورة منشورة بالفعل.',
            ], 422);
        }

        $course->update([
            'status' => 'published',
        ]);

        $this->clearCoursesCache(
            $user->id
        );

        $course->load([
            'teacher:id,name',
            'category:id,name',
        ]);

        return response()->json([
            'message' => 'تم نشر الدورة بنجاح.',
            'data' => $course,
        ]);
    }

    /**
     * تنظيف Cache الكورسات.
     */
    private function clearCoursesCache(
        int $teacherId
    ): void {
        Cache::tags([
            'courses',
        ])->flush();

        Cache::tags([
            'teacher:' . $teacherId,
        ])->flush();
    }
}