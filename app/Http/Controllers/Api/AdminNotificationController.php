<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Throwable;

class AdminNotificationController extends Controller
{
    /**
     * إرسال Push Notification لمستخدم محدد.
     */
    public function sendToUser(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],
            'title' => [
                'required',
                'string',
                'max:255',
            ],
            'body' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات الإشعار غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = User::find($request->user_id);

        $deviceTokens = DeviceToken::query()
            ->where('user_id', $user->id)
            ->pluck('token')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($deviceTokens)) {
            return response()->json([
                'message' => 'لا توجد أجهزة مسجلة لهذا المستخدم.',
            ], 404);
        }

        try {
            $messaging = $this->createMessaging();

            $notification = Notification::create(
                $request->title,
                $request->body
            );

            $message = CloudMessage::new()
                ->withNotification($notification)
                ->withData([
                    'type' => 'admin_notification',
                    'user_id' => (string) $user->id,
                ]);

            $report = $messaging->sendMulticast(
                $message,
                $deviceTokens
            );

            $successfulCount = $report->successes()->count();
            $failedCount = $report->failures()->count();

            $invalidTokens = $this->removeInvalidTokens($report);

            $notificationLog = NotificationLog::create([
                'admin_id' => $request->user()->id,
                'user_id' => $user->id,
                'target_type' => 'user',
                'title' => $request->title,
                'body' => $request->body,
                'devices_count' => count($deviceTokens),
                'successful_count' => $successfulCount,
                'failed_count' => $failedCount,
                'sent_at' => now(),
            ]);

            return response()->json([
                'message' => 'تم إرسال الإشعار بنجاح.',
                'data' => [
                    'notification_log_id' => $notificationLog->id,
                    'user_id' => $user->id,
                    'title' => $request->title,
                    'body' => $request->body,
                    'devices_count' => count($deviceTokens),
                    'successful' => $successfulCount,
                    'failed' => $failedCount,
                    'removed_invalid_tokens' => count($invalidTokens),
                    'sent_at' => $notificationLog->sent_at,
                ],
            ]);
        } catch (Throwable $exception) {
            Log::error('Firebase notification failed.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'حدث خطأ أثناء إرسال الإشعار.',
                'error' => config('app.debug')
                    ? $exception->getMessage()
                    : null,
            ], 500);
        }
    }

    /**
     * إرسال Push Notification إلى جميع الطلاب.
     */
    public function sendToAllStudents(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => [
                'required',
                'string',
                'max:255',
            ],
            'body' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات الإشعار غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $studentIds = User::query()
            ->where('role', 'student')
            ->pluck('id');

        if ($studentIds->isEmpty()) {
            return response()->json([
                'message' => 'لا يوجد طلاب مسجلون.',
            ], 404);
        }

        $deviceTokens = DeviceToken::query()
            ->whereIn('user_id', $studentIds)
            ->pluck('token')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($deviceTokens)) {
            return response()->json([
                'message' => 'لا توجد أجهزة مسجلة للطلاب.',
            ], 404);
        }

        try {
            $messaging = $this->createMessaging();

            $notification = Notification::create(
                $request->title,
                $request->body
            );

            $message = CloudMessage::new()
                ->withNotification($notification)
                ->withData([
                    'type' => 'admin_notification',
                    'target' => 'all_students',
                ]);

            $report = $messaging->sendMulticast(
                $message,
                $deviceTokens
            );

            $successfulCount = $report->successes()->count();
            $failedCount = $report->failures()->count();

            $invalidTokens = $this->removeInvalidTokens($report);

            $notificationLog = NotificationLog::create([
                'admin_id' => $request->user()->id,
                'user_id' => null,
                'target_type' => 'all_students',
                'title' => $request->title,
                'body' => $request->body,
                'devices_count' => count($deviceTokens),
                'successful_count' => $successfulCount,
                'failed_count' => $failedCount,
                'sent_at' => now(),
            ]);

            return response()->json([
                'message' => 'تم إرسال الإشعار لجميع الطلاب بنجاح.',
                'data' => [
                    'notification_log_id' => $notificationLog->id,
                    'students_count' => $studentIds->count(),
                    'devices_count' => count($deviceTokens),
                    'successful' => $successfulCount,
                    'failed' => $failedCount,
                    'removed_invalid_tokens' => count($invalidTokens),
                    'sent_at' => $notificationLog->sent_at,
                ],
            ]);
        } catch (Throwable $exception) {
            Log::error('Firebase bulk student notification failed.', [
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'حدث خطأ أثناء إرسال الإشعار للطلاب.',
                'error' => config('app.debug')
                    ? $exception->getMessage()
                    : null,
            ], 500);
        }
    }

    /**
     * إرسال Push Notification إلى جميع المدرسين.
     */
    public function sendToAllTeachers(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => [
                'required',
                'string',
                'max:255',
            ],
            'body' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات الإشعار غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $teacherIds = User::query()
            ->where('role', 'teacher')
            ->pluck('id');

        if ($teacherIds->isEmpty()) {
            return response()->json([
                'message' => 'لا يوجد مدرسون مسجلون.',
            ], 404);
        }

        $deviceTokens = DeviceToken::query()
            ->whereIn('user_id', $teacherIds)
            ->pluck('token')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($deviceTokens)) {
            return response()->json([
                'message' => 'لا توجد أجهزة مسجلة للمدرسين.',
            ], 404);
        }

        try {
            $messaging = $this->createMessaging();

            $notification = Notification::create(
                $request->title,
                $request->body
            );

            $message = CloudMessage::new()
                ->withNotification($notification)
                ->withData([
                    'type' => 'admin_notification',
                    'target' => 'all_teachers',
                ]);

            $report = $messaging->sendMulticast(
                $message,
                $deviceTokens
            );

            $successfulCount = $report->successes()->count();
            $failedCount = $report->failures()->count();

            $invalidTokens = $this->removeInvalidTokens($report);

            $notificationLog = NotificationLog::create([
                'admin_id' => $request->user()->id,
                'user_id' => null,
                'target_type' => 'all_teachers',
                'title' => $request->title,
                'body' => $request->body,
                'devices_count' => count($deviceTokens),
                'successful_count' => $successfulCount,
                'failed_count' => $failedCount,
                'sent_at' => now(),
            ]);

            return response()->json([
                'message' => 'تم إرسال الإشعار لجميع المدرسين بنجاح.',
                'data' => [
                    'notification_log_id' => $notificationLog->id,
                    'teachers_count' => $teacherIds->count(),
                    'devices_count' => count($deviceTokens),
                    'successful' => $successfulCount,
                    'failed' => $failedCount,
                    'removed_invalid_tokens' => count($invalidTokens),
                    'sent_at' => $notificationLog->sent_at,
                ],
            ]);
        } catch (Throwable $exception) {
            Log::error('Firebase bulk teacher notification failed.', [
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'حدث خطأ أثناء إرسال الإشعار للمدرسين.',
                'error' => config('app.debug')
                    ? $exception->getMessage()
                    : null,
            ], 500);
        }
    }

    /**
     * عرض سجل الإشعارات - Admin فقط.
     */
    public function index(Request $request): JsonResponse
    {
        $notifications = NotificationLog::query()
            ->latest('sent_at')
            ->paginate(15);

        return response()->json([
            'message' => 'تم جلب سجل الإشعارات بنجاح.',
            'data' => $notifications,
        ]);
    }

    /**
     * إنشاء Firebase Messaging instance.
     */
    private function createMessaging()
    {
        $credentialsPath = base_path(
            env(
                'FIREBASE_CREDENTIALS',
                'storage/app/firebase/service-account.json'
            )
        );

        if (!file_exists($credentialsPath)) {
            throw new \RuntimeException(
                'Firebase credentials file not found.'
            );
        }

        $factory = (new Factory())
            ->withServiceAccount($credentialsPath);

        return $factory->createMessaging();
    }

    /**
     * حذف Device Tokens غير الصالحة.
     */
    private function removeInvalidTokens($report): array
    {
        $invalidTokens = array_values(array_unique(array_merge(
            $report->invalidTokens(),
            $report->unknownTokens()
        )));

        if (!empty($invalidTokens)) {
            DeviceToken::query()
                ->whereIn('token', $invalidTokens)
                ->delete();
        }

        return $invalidTokens;
    }
}