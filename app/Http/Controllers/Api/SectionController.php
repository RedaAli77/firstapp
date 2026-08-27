<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

class SectionController extends Controller
{
    /**
     * عرض أقسام دورة معينة.
     */
    public function index(
        Request $request,
        Course $course
    ): JsonResponse {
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
            15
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
            'course:' .
            $course->id .
            ':sections:' .
            md5(json_encode([
                'per_page' => $perPage,
                'page' => $page,
            ]));

        /*
        |--------------------------------------------------------------------------
        | Cache لمدة 10 دقائق
        |--------------------------------------------------------------------------
        */

        $sections = Cache::tags([
            'sections',
            'course:' . $course->id,
        ])->remember(
            $cacheKey,
            now()->addMinutes(10),
            function () use (
                $course,
                $perPage
            ) {
                return $course->sections()
                    ->select([
                        'id',
                        'course_id',
                        'title',
                        'sort_order',
                        'created_at',
                        'updated_at',
                    ])
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->paginate($perPage)
                    ->withQueryString();
            }
        );

        return response()->json([
            'message' => 'تم جلب أقسام الدورة بنجاح.',
            'data' => $sections,
        ]);
    }

    /**
     * إنشاء قسم جديد داخل دورة.
     */
    public function store(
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
                'message' => 'ليس لديك صلاحية إضافة قسم لهذه الدورة.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Validation
        |--------------------------------------------------------------------------
        */

        $validator = Validator::make($request->all(), [
            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:999999',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات القسم غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Create Section
        |--------------------------------------------------------------------------
        */

        $section = Section::create([
            'course_id' => $course->id,
            'title' => trim($request->title),
            'sort_order' => $request->input(
                'sort_order',
                0
            ),
        ]);

        /*
        |--------------------------------------------------------------------------
        | Clear Cache
        |--------------------------------------------------------------------------
        */

        $this->clearSectionsCache(
            $course->id
        );

        return response()->json([
            'message' => 'تم إنشاء القسم بنجاح.',
            'data' => $section,
        ], 201);
    }

    /**
     * تعديل قسم.
     */
    public function update(
        Request $request,
        Course $course,
        Section $section
    ): JsonResponse {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Authorization
        |--------------------------------------------------------------------------
        */

        if ($course->teacher_id !== $user->id) {
            return response()->json([
                'message' => 'ليس لديك صلاحية تعديل أقسام هذه الدورة.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Relationship Check
        |--------------------------------------------------------------------------
        */

        if ($section->course_id !== $course->id) {
            return response()->json([
                'message' => 'القسم لا ينتمي إلى هذه الدورة.',
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | Validation
        |--------------------------------------------------------------------------
        */

        $validator = Validator::make($request->all(), [
            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'sort_order' => [
                'sometimes',
                'required',
                'integer',
                'min:0',
                'max:999999',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات القسم غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Prepare Data
        |--------------------------------------------------------------------------
        */

        $data = $request->only([
            'title',
            'sort_order',
        ]);

        if (array_key_exists('title', $data)) {
            $data['title'] = trim(
                $data['title']
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Update Section
        |--------------------------------------------------------------------------
        */

        $section->update(
            $data
        );

        /*
        |--------------------------------------------------------------------------
        | Clear Cache
        |--------------------------------------------------------------------------
        */

        $this->clearSectionsCache(
            $course->id
        );

        return response()->json([
            'message' => 'تم تعديل القسم بنجاح.',
            'data' => $section->fresh(),
        ]);
    }

    /**
     * حذف قسم.
     */
    public function destroy(
        Request $request,
        Course $course,
        Section $section
    ): JsonResponse {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Authorization
        |--------------------------------------------------------------------------
        */

        if ($course->teacher_id !== $user->id) {
            return response()->json([
                'message' => 'ليس لديك صلاحية حذف أقسام هذه الدورة.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Relationship Check
        |--------------------------------------------------------------------------
        */

        if ($section->course_id !== $course->id) {
            return response()->json([
                'message' => 'القسم لا ينتمي إلى هذه الدورة.',
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | Delete Section
        |--------------------------------------------------------------------------
        */

        $section->delete();

        /*
        |--------------------------------------------------------------------------
        | Clear Cache
        |--------------------------------------------------------------------------
        */

        $this->clearSectionsCache(
            $course->id
        );

        return response()->json([
            'message' => 'تم حذف القسم بنجاح.',
        ]);
    }

    /**
     * حذف Cache أقسام الكورس.
     */
    private function clearSectionsCache(
        int $courseId
    ): void {
        Cache::tags([
            'sections',
            'course:' . $courseId,
        ])->flush();
    }
}