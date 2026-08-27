<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class LessonController extends Controller
{
    /**
     * عرض دروس قسم معين.
     */
    public function index(
        Request $request,
        Course $course,
        Section $section
    ): JsonResponse {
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
            ':section:' .
            $section->id .
            ':lessons:' .
            md5(json_encode([
                'per_page' => $perPage,
                'page' => $page,
            ]));

        /*
        |--------------------------------------------------------------------------
        | Cache لمدة 10 دقائق
        |--------------------------------------------------------------------------
        */

        $lessons = Cache::tags([
            'lessons',
            'course:' . $course->id,
            'section:' . $section->id,
        ])->remember(
            $cacheKey,
            now()->addMinutes(10),
            function () use (
                $section,
                $perPage
            ) {
                return $section->lessons()
                    ->select([
                        'id',
                        'section_id',
                        'title',
                        'description',
                        'sort_order',
                        'type',
                        'duration_seconds',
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
            'message' => 'تم جلب الدروس بنجاح.',
            'data' => $lessons,
        ]);
    }

    /**
     * إنشاء درس جديد.
     */
    public function store(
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
                'message' => 'ليس لديك صلاحية إضافة درس لهذه الدورة.',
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
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],
            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:999999',
            ],
            'type' => [
                'required',
                'in:video,text',
            ],
            'duration_seconds' => [
                'nullable',
                'integer',
                'min:0',
                'max:86400',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات الدرس غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Create Lesson
        |--------------------------------------------------------------------------
        */

        $lesson = Lesson::create([
            'section_id' => $section->id,
            'title' => trim($request->title),
            'description' => $request->description,
            'sort_order' => $request->input(
                'sort_order',
                0
            ),
            'type' => $request->type,
            'video_path' => null,
            'duration_seconds' => $request->duration_seconds,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Clear Cache
        |--------------------------------------------------------------------------
        */

        $this->clearLessonsCache(
            $course->id,
            $section->id
        );

        return response()->json([
            'message' => 'تم إنشاء الدرس بنجاح.',
            'data' => $lesson,
        ], 201);
    }

    /**
     * تعديل درس.
     */
    public function update(
        Request $request,
        Course $course,
        Section $section,
        Lesson $lesson
    ): JsonResponse {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Authorization
        |--------------------------------------------------------------------------
        */

        if ($course->teacher_id !== $user->id) {
            return response()->json([
                'message' => 'ليس لديك صلاحية تعديل هذا الدرس.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Relationship Checks
        |--------------------------------------------------------------------------
        */

        if ($section->course_id !== $course->id) {
            return response()->json([
                'message' => 'القسم لا ينتمي إلى هذه الدورة.',
            ], 404);
        }

        if ($lesson->section_id !== $section->id) {
            return response()->json([
                'message' => 'الدرس لا ينتمي إلى هذا القسم.',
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
            'description' => [
                'sometimes',
                'nullable',
                'string',
                'max:5000',
            ],
            'sort_order' => [
                'sometimes',
                'required',
                'integer',
                'min:0',
                'max:999999',
            ],
            'type' => [
                'sometimes',
                'required',
                'in:video,text',
            ],
            'duration_seconds' => [
                'sometimes',
                'nullable',
                'integer',
                'min:0',
                'max:86400',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات الدرس غير صحيحة.',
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
            'description',
            'sort_order',
            'type',
            'duration_seconds',
        ]);

        if (array_key_exists('title', $data)) {
            $data['title'] = trim(
                $data['title']
            );
        }

        /*
        |--------------------------------------------------------------------------
        | If Type Changes Away From Video
        |--------------------------------------------------------------------------
        |
        | إذا غيّر المدرس نوع الدرس من video إلى text،
        | نحذف الفيديو القديم ونلغي video_path.
        |
        */

        if (
            array_key_exists('type', $data) &&
            $data['type'] === 'text' &&
            $lesson->video_path
        ) {
            if (
                Storage::disk('local')
                    ->exists($lesson->video_path)
            ) {
                Storage::disk('local')
                    ->delete($lesson->video_path);
            }

            $data['video_path'] = null;
        }

        /*
        |--------------------------------------------------------------------------
        | Update Lesson
        |--------------------------------------------------------------------------
        */

        $lesson->update(
            $data
        );

        /*
        |--------------------------------------------------------------------------
        | Clear Cache
        |--------------------------------------------------------------------------
        */

        $this->clearLessonsCache(
            $course->id,
            $section->id
        );

        return response()->json([
            'message' => 'تم تعديل الدرس بنجاح.',
            'data' => $lesson->fresh(),
        ]);
    }

    /**
     * حذف درس.
     */
    public function destroy(
        Request $request,
        Course $course,
        Section $section,
        Lesson $lesson
    ): JsonResponse {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Authorization
        |--------------------------------------------------------------------------
        */

        if ($course->teacher_id !== $user->id) {
            return response()->json([
                'message' => 'ليس لديك صلاحية حذف هذا الدرس.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Relationship Checks
        |--------------------------------------------------------------------------
        */

        if ($section->course_id !== $course->id) {
            return response()->json([
                'message' => 'القسم لا ينتمي إلى هذه الدورة.',
            ], 404);
        }

        if ($lesson->section_id !== $section->id) {
            return response()->json([
                'message' => 'الدرس لا ينتمي إلى هذا القسم.',
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | Delete Video File
        |--------------------------------------------------------------------------
        */

        if (
            $lesson->video_path &&
            Storage::disk('local')
                ->exists($lesson->video_path)
        ) {
            Storage::disk('local')
                ->delete($lesson->video_path);
        }

        /*
        |--------------------------------------------------------------------------
        | Delete Lesson
        |--------------------------------------------------------------------------
        */

        $lesson->delete();

        /*
        |--------------------------------------------------------------------------
        | Clear Cache
        |--------------------------------------------------------------------------
        */

        $this->clearLessonsCache(
            $course->id,
            $section->id
        );

        return response()->json([
            'message' => 'تم حذف الدرس بنجاح.',
        ]);
    }

    /**
     * حذف Cache دروس القسم.
     */
    private function clearLessonsCache(
        int $courseId,
        int $sectionId
    ): void {
        Cache::tags([
            'lessons',
            'course:' . $courseId,
            'section:' . $sectionId,
        ])->flush();
    }
}