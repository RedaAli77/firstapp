<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherDashboardController extends Controller
{
    public function index(
        Request $request
    ): JsonResponse {
        $user = $request->user();

        if (!$user->hasRole('teacher')) {
            return response()->json([
                'message' => 'هذا القسم مخصص للمدرسين فقط.',
            ], 403);
        }

        $courseIds = Course::query()
            ->where('teacher_id', $user->id)
            ->pluck('id');

        $coursesCount = $courseIds->count();

        $studentsCount = $courseIds->isEmpty()
            ? 0
            : CourseEnrollment::query()
                ->whereIn('course_id', $courseIds)
                ->distinct('student_id')
                ->count('student_id');

        $lessonsCount = $courseIds->isEmpty()
            ? 0
            : Lesson::query()
                ->whereHas('section', function ($query) use ($courseIds) {
                    $query->whereIn(
                        'course_id',
                        $courseIds
                    );
                })
                ->count();

        /*
        |--------------------------------------------------------------------------
        | Notifications
        |--------------------------------------------------------------------------
        |
        | إذا نظام الإشعارات عندك يستخدم Laravel Notifications،
        | نستخدم notifications() الموجودة على User.
        |
        */

        $notificationsCount = $user
            ->notifications()
            ->count();

        $unreadNotificationsCount = $user
            ->unreadNotifications()
            ->count();

        return response()->json([
            'message' => 'تم جلب إحصائيات لوحة المدرس بنجاح.',
            'data' => [
                'courses_count' => $coursesCount,
                'students_count' => $studentsCount,
                'lessons_count' => $lessonsCount,
                'notifications_count' => $notificationsCount,
                'unread_notifications_count' => $unreadNotificationsCount,
            ],
        ]);
    }
}