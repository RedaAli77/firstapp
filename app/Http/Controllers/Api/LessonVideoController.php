<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class LessonVideoController extends Controller
{
    /**
     * رفع فيديو لدرس.
     */
    public function store(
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

        // فقط المدرس صاحب الدورة يستطيع رفع الفيديو.
        if ($course->teacher_id !== $user->id) {
            return response()->json([
                'message' =>
                    'ليس لديك صلاحية رفع فيديو لهذه الدورة.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Relationships
        |--------------------------------------------------------------------------
        */

        // القسم يجب أن يكون تابعًا للدورة.
        if ($section->course_id !== $course->id) {
            return response()->json([
                'message' =>
                    'القسم لا ينتمي إلى هذه الدورة.',
            ], 404);
        }

        // الدرس يجب أن يكون تابعًا للقسم.
        if ($lesson->section_id !== $section->id) {
            return response()->json([
                'message' =>
                    'الدرس لا ينتمي إلى هذا القسم.',
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Uploaded Video
        |--------------------------------------------------------------------------
        |
        | 512000 KB = تقريبًا 500 MB.
        |
        | نتحقق من:
        | - وجود الملف.
        | - أنه ملف Uploaded File.
        | - MIME الخاص بـ MP4.
        | - الامتداد mp4.
        | - الحجم الأقصى.
        |
        */

        $validator = Validator::make(
            $request->all(),
            [
                'video' => [
                    'required',
                    'file',

                    // MIME الحقيقي يجب أن يكون MP4.
                    'mimetypes:video/mp4,application/mp4',

                    // الامتداد يجب أن يكون mp4.
                    'extensions:mp4',

                    // أقصى حجم تقريبًا 500MB.
                    'max:512000',
                ],
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'message' =>
                    'ملف الفيديو غير صالح.',

                'errors' =>
                    $validator->errors(),
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Uploaded File
        |--------------------------------------------------------------------------
        */

        $video = $request->file('video');

        if (!$video || !$video->isValid()) {
            return response()->json([
                'message' =>
                    'فشل رفع ملف الفيديو.',
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Secure Filename
        |--------------------------------------------------------------------------
        |
        | لا نستخدم اسم الملف الأصلي نهائيًا.
        | يتم إنشاء UUID جديد.
        |
        */

        $fileName =
            Str::uuid()->toString() .
            '.mp4';

        /*
        |--------------------------------------------------------------------------
        | Private Directory
        |--------------------------------------------------------------------------
        |
        | الفيديو يتم تخزينه على disk: local
        | وليس public.
        |
        */

        $directory =
            'course-videos/' .
            $course->id .
            '/lessons/' .
            $lesson->id;

        $oldVideoPath =
            $lesson->video_path;

        $newVideoPath = null;

        try {
            /*
            |--------------------------------------------------------------------------
            | Store New Video Privately
            |--------------------------------------------------------------------------
            */

            $newVideoPath = $video->storeAs(
                $directory,
                $fileName,
                'local'
            );

            if (!$newVideoPath) {
                throw new \RuntimeException(
                    'Could not store uploaded video.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Save New Video Path
            |--------------------------------------------------------------------------
            */

            $lesson->update([
                'video_path' =>
                    $newVideoPath,

                'type' =>
                    'video',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Delete Old Video
            |--------------------------------------------------------------------------
            |
            | نحذف الفيديو القديم فقط بعد نجاح:
            |
            | 1. رفع الفيديو الجديد.
            | 2. تحديث قاعدة البيانات.
            |
            */

            if (
                $oldVideoPath &&
                $oldVideoPath !== $newVideoPath &&
                Storage::disk('local')
                    ->exists($oldVideoPath)
            ) {
                Storage::disk('local')
                    ->delete($oldVideoPath);
            }

            /*
            |--------------------------------------------------------------------------
            | Success
            |--------------------------------------------------------------------------
            */

            return response()->json([
                'message' =>
                    'تم رفع الفيديو بنجاح.',

                'data' => [
                    'lesson_id' =>
                        $lesson->id,

                    'video_uploaded' =>
                        true,
                ],
            ], 201);
        } catch (Throwable $exception) {
            /*
            |--------------------------------------------------------------------------
            | Cleanup Failed Upload
            |--------------------------------------------------------------------------
            |
            | إذا تم تخزين الملف الجديد ثم حدث خطأ،
            | نحذفه حتى لا يبقى ملف يتيم.
            |
            */

            if (
                $newVideoPath &&
                Storage::disk('local')
                    ->exists($newVideoPath)
            ) {
                Storage::disk('local')
                    ->delete($newVideoPath);
            }

            /*
            |--------------------------------------------------------------------------
            | Security Logging
            |--------------------------------------------------------------------------
            */

            Log::error(
                'Lesson video upload failed.',
                [
                    'course_id' =>
                        $course->id,

                    'section_id' =>
                        $section->id,

                    'lesson_id' =>
                        $lesson->id,

                    'user_id' =>
                        $user->id,

                    'error' =>
                        $exception->getMessage(),
                ]
            );

            /*
            |--------------------------------------------------------------------------
            | Error Response
            |--------------------------------------------------------------------------
            |
            | في Production لا نعرض تفاصيل الخطأ للمستخدم.
            |
            */

            return response()->json([
                'message' =>
                    'حدث خطأ أثناء رفع الفيديو.',

                'error' =>
                    config('app.debug')
                        ? $exception->getMessage()
                        : null,
            ], 500);
        }
    }

    /**
     * مشاهدة فيديو الدرس.
     *
     * صلاحية الطالب المشترك يتم التحقق منها
     * بواسطة course.enrolled في الـ Route.
     */
    public function show(
        Request $request,
        Course $course,
        Section $section,
        Lesson $lesson
    ): JsonResponse|BinaryFileResponse {
        /*
        |--------------------------------------------------------------------------
        | Validate Relationships
        |--------------------------------------------------------------------------
        */

        if ($section->course_id !== $course->id) {
            return response()->json([
                'message' =>
                    'القسم لا ينتمي إلى هذه الدورة.',
            ], 404);
        }

        if ($lesson->section_id !== $section->id) {
            return response()->json([
                'message' =>
                    'الدرس لا ينتمي إلى هذا القسم.',
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | Check Video
        |--------------------------------------------------------------------------
        */

        if (!$lesson->video_path) {
            return response()->json([
                'message' =>
                    'لا يوجد فيديو لهذا الدرس.',
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Stored Video Path
        |--------------------------------------------------------------------------
        |
        | يجب أن يكون مسار الفيديو داخل مجلد:
        |
        | course-videos/{course}/lessons/{lesson}/
        |
        | هذا يمنع استخدام video_path للوصول إلى
        | ملف تابع لكورس أو درس آخر.
        |
        */

        $expectedDirectory =
            'course-videos/' .
            $course->id .
            '/lessons/' .
            $lesson->id .
            '/';

        if (
            !str_starts_with(
                $lesson->video_path,
                $expectedDirectory
            )
        ) {
            Log::warning(
                'Invalid lesson video path detected.',
                [
                    'course_id' =>
                        $course->id,

                    'section_id' =>
                        $section->id,

                    'lesson_id' =>
                        $lesson->id,

                    'video_path' =>
                        $lesson->video_path,

                    'user_id' =>
                        $request->user()?->id,
                ]
            );

            return response()->json([
                'message' =>
                    'مسار ملف الفيديو غير صالح.',
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | Local Private Storage
        |--------------------------------------------------------------------------
        */

        $disk =
            Storage::disk('local');

        /*
        |--------------------------------------------------------------------------
        | Check File Exists
        |--------------------------------------------------------------------------
        */

        if (
            !$disk->exists(
                $lesson->video_path
            )
        ) {
            Log::warning(
                'Lesson video file missing.',
                [
                    'course_id' =>
                        $course->id,

                    'section_id' =>
                        $section->id,

                    'lesson_id' =>
                        $lesson->id,

                    'video_path' =>
                        $lesson->video_path,
                ]
            );

            return response()->json([
                'message' =>
                    'ملف الفيديو غير موجود.',
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | Secure Local Path
        |--------------------------------------------------------------------------
        */

        $fullPath =
            $disk->path(
                $lesson->video_path
            );

        /*
        |--------------------------------------------------------------------------
        | Return Video
        |--------------------------------------------------------------------------
        |
        | لا يوجد Public URL للفيديو.
        |
        | الوصول إليه يجب أن يمر من هذا
        | Endpoint المحمي.
        |
        */

        return response()->file(
            $fullPath,
            [
                'Content-Type' =>
                    'video/mp4',

                'Content-Disposition' =>
                    'inline',

                'X-Content-Type-Options' =>
                    'nosniff',

                'Cache-Control' =>
                    'private, no-store, no-cache, must-revalidate',

                'Pragma' =>
                    'no-cache',

                'Expires' =>
                    '0',

                'Accept-Ranges' =>
                    'bytes',
            ]
        );
    }
}