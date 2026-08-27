<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Throwable;

class NotificationController extends Controller
{
    /**
     * عرض صفحة الإشعارات وسجل الإرسال.
     */
    public function index(Request $request)
    {
        $page = $request->integer('page', 1);

        $notifications = Cache::remember(
            "admin_notifications_page_{$page}",
            now()->addMinutes(10),
            function () {
                return NotificationLog::query()
                    ->with([
                        'user:id,name,phone',
                    ])
                    ->latest('sent_at')
                    ->paginate(15);
            }
        );

        $users = User::query()
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'phone',
            ]);

        return view(
            'admin.notifications.index',
            compact(
                'notifications',
                'users'
            )
        );
    }

    /**
     * إرسال إشعار من لوحة الإدارة.
     */
    public function send(Request $request)
    {
        $validated = $request->validate([
            'target' => [
                'required',
                'in:all_students,all_teachers,user',
            ],

            'user_id' => [
                'nullable',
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

        /*
        |--------------------------------------------------------------------------
        | إذا اختار مستخدم محدد يجب إرسال user_id
        |--------------------------------------------------------------------------
        */

        if (
            $validated['target'] === 'user'
            && empty($validated['user_id'])
        ) {
            return back()
                ->withErrors([
                    'user_id' => 'يجب اختيار المستخدم.',
                ])
                ->withInput();
        }

        try {

            /*
            |--------------------------------------------------------------------------
            | تحديد المستخدمين المستهدفين
            |--------------------------------------------------------------------------
            */

            $targetUserIds = collect();

            $selectedUser = null;

            if ($validated['target'] === 'all_students') {

                $targetUserIds = User::role('student')
                    ->pluck('id');

            } elseif ($validated['target'] === 'all_teachers') {

                $targetUserIds = User::role('teacher')
                    ->pluck('id');

            } elseif ($validated['target'] === 'user') {

                $selectedUser = User::query()
                    ->findOrFail(
                        $validated['user_id']
                    );

                $targetUserIds = collect([
                    $selectedUser->id,
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | التأكد من وجود مستخدمين
            |--------------------------------------------------------------------------
            */

            if ($targetUserIds->isEmpty()) {
                return back()
                    ->withErrors([
                        'target' => 'لا يوجد مستخدمون ضمن الفئة المحددة.',
                    ])
                    ->withInput();
            }

            /*
            |--------------------------------------------------------------------------
            | جلب Device Tokens
            |--------------------------------------------------------------------------
            */

            $deviceTokens = DeviceToken::query()
                ->whereIn(
                    'user_id',
                    $targetUserIds
                )
                ->pluck('token')
                ->filter()
                ->unique()
                ->values()
                ->all();

            /*
            |--------------------------------------------------------------------------
            | يجب وجود جهاز واحد على الأقل
            |--------------------------------------------------------------------------
            */

            if (empty($deviceTokens)) {

                return back()
                    ->withErrors([
                        'target' => 'لا توجد أجهزة مسجلة لاستلام الإشعار.',
                    ])
                    ->withInput();
            }

            /*
            |--------------------------------------------------------------------------
            | Firebase
            |--------------------------------------------------------------------------
            */

            $messaging = $this->createMessaging();

            $notification = Notification::create(
                $validated['title'],
                $validated['body']
            );

            /*
            |--------------------------------------------------------------------------
            | البيانات الإضافية
            |--------------------------------------------------------------------------
            */

            $data = [
                'type' => 'admin_notification',
                'target' => $validated['target'],
            ];

            if ($selectedUser) {
                $data['user_id'] =
                    (string) $selectedUser->id;
            }

            $message = CloudMessage::new()
                ->withNotification(
                    $notification
                )
                ->withData(
                    $data
                );

            /*
            |--------------------------------------------------------------------------
            | إرسال الإشعار
            |--------------------------------------------------------------------------
            */

            $report = $messaging->sendMulticast(
                $message,
                $deviceTokens
            );

            $successfulCount =
                $report->successes()->count();

            $failedCount =
                $report->failures()->count();

            /*
            |--------------------------------------------------------------------------
            | حذف التوكنات غير الصالحة
            |--------------------------------------------------------------------------
            */

            $invalidTokens =
                $this->removeInvalidTokens(
                    $report
                );

            /*
            |--------------------------------------------------------------------------
            | حفظ سجل الإشعار
            |--------------------------------------------------------------------------
            */

            DB::transaction(function () use (
                $request,
                $validated,
                $selectedUser,
                $deviceTokens,
                $successfulCount,
                $failedCount
            ) {

                NotificationLog::create([
                    'admin_id' =>
                        $request->user()->id,

                    'user_id' =>
                        $selectedUser?->id,

                    'target_type' =>
                        $validated['target'],

                    'title' =>
                        $validated['title'],

                    'body' =>
                        $validated['body'],

                    'devices_count' =>
                        count($deviceTokens),

                    'successful_count' =>
                        $successfulCount,

                    'failed_count' =>
                        $failedCount,

                    'sent_at' =>
                        now(),
                ]);
            });

            /*
            |--------------------------------------------------------------------------
            | تنظيف Cache سجل الإشعارات
            |--------------------------------------------------------------------------
            */

            $this->clearNotificationCache();

            return redirect()
                ->route(
                    'admin.notifications.index'
                )
                ->with(
                    'success',
                    'تم إرسال الإشعار بنجاح. نجح الإرسال إلى '
                    . $successfulCount
                    . ' جهاز، وفشل في '
                    . $failedCount
                    . ' جهاز.'
                );

        } catch (Throwable $exception) {

            Log::error(
                'Admin dashboard notification failed.',
                [
                    'admin_id' =>
                        $request->user()?->id,

                    'target' =>
                        $validated['target'] ?? null,

                    'error' =>
                        $exception->getMessage(),
                ]
            );

            return back()
                ->withErrors([
                    'notification' =>
                        config('app.debug')
                            ? 'حدث خطأ أثناء الإرسال: '
                                . $exception->getMessage()
                            : 'حدث خطأ أثناء إرسال الإشعار.',
                ])
                ->withInput();
        }
    }

    /**
     * إنشاء Firebase Messaging.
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
            ->withServiceAccount(
                $credentialsPath
            );

        return $factory->createMessaging();
    }

    /**
     * حذف Device Tokens غير الصالحة.
     */
    private function removeInvalidTokens($report): array
    {
        $invalidTokens = array_values(
            array_unique(
                array_merge(
                    $report->invalidTokens(),
                    $report->unknownTokens()
                )
            )
        );

        if (!empty($invalidTokens)) {

            DeviceToken::query()
                ->whereIn(
                    'token',
                    $invalidTokens
                )
                ->delete();
        }

        return $invalidTokens;
    }

    /**
     * حذف Cache سجل الإشعارات فقط.
     */
    private function clearNotificationCache(): void
    {
        for ($page = 1; $page <= 100; $page++) {

            Cache::forget(
                "admin_notifications_page_{$page}"
            );
        }
    }
}