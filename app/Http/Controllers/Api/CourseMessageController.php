<?php

namespace App\Http\Controllers\Api;

use App\Events\CourseMessageSent;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

class CourseMessageController extends Controller
{
    /**
     * عرض رسائل الكورس.
     */
    public function index(
        Request $request,
        Course $course
    ): JsonResponse {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Authentication
        |--------------------------------------------------------------------------
        */

        if (!$user) {
            return response()->json([
                'message' => 'يجب تسجيل الدخول أولاً.',
            ], 401);
        }

        /*
        |--------------------------------------------------------------------------
        | Authorization
        |--------------------------------------------------------------------------
        */

        if (!$this->canAccessCourseChat(
            $user,
            $course
        )) {
            return response()->json([
                'message' => 'ليس لديك صلاحية الوصول إلى محادثة هذا الكورس.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Pagination Validation
        |--------------------------------------------------------------------------
        */

        $validator = Validator::make(
            $request->all(),
            [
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
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات Pagination غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $perPage = (int) $request->input(
            'per_page',
            50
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
            ':messages:' .
            md5(json_encode([
                'per_page' => $perPage,
                'page' => $page,
            ]));

        /*
        |--------------------------------------------------------------------------
        | Messages - Cache 10 Minutes
        |--------------------------------------------------------------------------
        */

        $messages = Cache::tags([
            'course-messages',
            'course:' . $course->id,
        ])->remember(
            $cacheKey,
            now()->addMinutes(10),
            function () use (
                $course,
                $perPage
            ) {
                return CourseMessage::query()
                    ->where(
                        'course_id',
                        $course->id
                    )
                    ->with([
                        'sender:id,name,phone',
                    ])
                    ->orderByDesc('sent_at')
                    ->paginate($perPage)
                    ->withQueryString();
            }
        );

        return response()->json([
            'message' => 'تم جلب رسائل الكورس بنجاح.',
            'data' => $messages,
        ]);
    }

    /**
     * إرسال رسالة داخل الكورس.
     */
    public function store(
        Request $request,
        Course $course
    ): JsonResponse {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Authentication
        |--------------------------------------------------------------------------
        */

        if (!$user) {
            return response()->json([
                'message' => 'يجب تسجيل الدخول أولاً.',
            ], 401);
        }

        /*
        |--------------------------------------------------------------------------
        | Authorization
        |--------------------------------------------------------------------------
        */

        if (!$this->canAccessCourseChat(
            $user,
            $course
        )) {
            return response()->json([
                'message' => 'ليس لديك صلاحية إرسال رسالة في هذا الكورس.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Validation
        |--------------------------------------------------------------------------
        */

        $validator = Validator::make(
            $request->all(),
            [
                'message' => [
                    'required',
                    'string',
                    'max:5000',
                ],
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات الرسالة غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Clean Message
        |--------------------------------------------------------------------------
        */

        $messageText = trim(
            (string) $request->input('message')
        );

        if ($messageText === '') {
            return response()->json([
                'message' => 'الرسالة لا يمكن أن تكون فارغة.',
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Create Message
        |--------------------------------------------------------------------------
        */

        $message = CourseMessage::create([
            'course_id' => $course->id,
            'sender_id' => $user->id,
            'message' => $messageText,
            'sent_at' => now(),
        ]);

        $message->load([
            'sender:id,name,phone',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Clear Messages Cache
        |--------------------------------------------------------------------------
        */

        $this->clearCourseMessagesCache(
            $course->id
        );

        /*
        |--------------------------------------------------------------------------
        | Realtime Broadcast
        |--------------------------------------------------------------------------
        */

        CourseMessageSent::dispatch(
            $message
        );

        return response()->json([
            'message' => 'تم إرسال الرسالة بنجاح.',
            'data' => $message,
        ], 201);
    }

    /**
     * التحقق من صلاحية دخول Chat الكورس.
     */
    private function canAccessCourseChat(
        $user,
        Course $course
    ): bool {
        /*
        |--------------------------------------------------------------------------
        | Teacher
        |--------------------------------------------------------------------------
        |
        | فقط المدرس صاحب الكورس.
        |
        */

        if ($user->hasRole('teacher')) {
            return
                (int) $course->teacher_id ===
                (int) $user->id;
        }

        /*
        |--------------------------------------------------------------------------
        | Student
        |--------------------------------------------------------------------------
        |
        | فقط الطالب المشترك بالكورس.
        |
        */

        if ($user->hasRole('student')) {
            return CourseEnrollment::query()
                ->where(
                    'student_id',
                    $user->id
                )
                ->where(
                    'course_id',
                    $course->id
                )
                ->exists();
        }

        /*
        |--------------------------------------------------------------------------
        | Other Roles
        |--------------------------------------------------------------------------
        */

        return false;
    }

    /**
     * حذف Cache رسائل الكورس.
     */
    private function clearCourseMessagesCache(
        int $courseId
    ): void {
        Cache::tags([
            'course-messages',
            'course:' . $courseId,
        ])->flush();
    }
}