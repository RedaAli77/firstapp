<?php

use App\Http\Controllers\Api\AdminNotificationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CourseAccessCodeController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\CourseEnrollmentController;
use App\Http\Controllers\Api\CourseMessageController;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\LessonController;
use App\Http\Controllers\Api\LessonProgressController;
use App\Http\Controllers\Api\LessonVideoController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\SectionController;
use App\Http\Controllers\Api\TeacherCourseStudentController;
use App\Http\Controllers\Api\TeacherDashboardController;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::post(
    '/auth/send-otp',
    [AuthController::class, 'sendOtp']
)->middleware([
    'throttle:otp-send',
]);

Route::post(
    '/auth/verify-otp',
    [AuthController::class, 'verifyOtp']
)->middleware([
    'throttle:otp-verify',
]);

Route::post(
    '/auth/logout',
    [AuthController::class, 'logout']
)->middleware([
    'auth:sanctum',
    'throttle:authenticated-api',
]);


/*
|--------------------------------------------------------------------------
| Authenticated User
|--------------------------------------------------------------------------
*/

Route::get('/user', function (Request $request) {
    return response()->json([
        'user' => $request->user(),
    ]);
})->middleware([
    'auth:sanctum',
    'throttle:authenticated-api',
]);


/*
|--------------------------------------------------------------------------
| Device Tokens
|--------------------------------------------------------------------------
*/

Route::post(
    '/device-tokens',
    [DeviceTokenController::class, 'store']
)->middleware([
    'auth:sanctum',
    'throttle:authenticated-api',
]);

Route::delete(
    '/device-tokens',
    [DeviceTokenController::class, 'destroy']
)->middleware([
    'auth:sanctum',
    'throttle:authenticated-api',
]);


/*
|--------------------------------------------------------------------------
| User Notifications
|--------------------------------------------------------------------------
*/

Route::get(
    '/notifications',
    [NotificationController::class, 'index']
)->middleware([
    'auth:sanctum',
    'throttle:authenticated-api',
]);


/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/

Route::get('/admin/test', function (Request $request) {
    return response()->json([
        'message' => 'أنت Admin ولديك صلاحية الوصول.',

        'user' => [
            'id' => $request->user()->id,
            'name' => $request->user()->name,
            'phone' => $request->user()->phone,
            'role' => $request->user()->role,
        ],
    ]);
})->middleware([
    'auth:sanctum',
    'role:admin',
    'throttle:authenticated-api',
]);


Route::get(
    '/admin/notifications',
    [AdminNotificationController::class, 'index']
)->middleware([
    'auth:sanctum',
    'role:admin',
    'throttle:authenticated-api',
]);


Route::post(
    '/admin/notifications/send-to-user',
    [AdminNotificationController::class, 'sendToUser']
)->middleware([
    'auth:sanctum',
    'role:admin',
    'throttle:authenticated-api',
]);


Route::post(
    '/admin/notifications/send-to-all-students',
    [AdminNotificationController::class, 'sendToAllStudents']
)->middleware([
    'auth:sanctum',
    'role:admin',
    'throttle:authenticated-api',
]);


Route::post(
    '/admin/notifications/send-to-all-teachers',
    [AdminNotificationController::class, 'sendToAllTeachers']
)->middleware([
    'auth:sanctum',
    'role:admin',
    'throttle:authenticated-api',
]);


/*
|--------------------------------------------------------------------------
| Teacher
|--------------------------------------------------------------------------
*/

Route::get(
    '/teacher/dashboard',
    [TeacherDashboardController::class, 'index']
)->middleware([
    'auth:sanctum',
    'role:teacher',
    'throttle:authenticated-api',
]);


Route::get(
    '/teacher/courses',
    [CourseController::class, 'myCourses']
)->middleware([
    'auth:sanctum',
    'role:teacher',
    'throttle:authenticated-api',
]);


Route::get(
    '/teacher/courses/{course}/students',
    [TeacherCourseStudentController::class, 'index']
)->middleware([
    'auth:sanctum',
    'role:teacher',
    'throttle:authenticated-api',
]);


/*
|--------------------------------------------------------------------------
| Courses
|--------------------------------------------------------------------------
|
| GET /courses مسار عام، لكنه محمي بـ Rate Limiting.
|
*/

Route::get(
    '/courses',
    [CourseController::class, 'index']
)->middleware([
    'throttle:public-api',
]);


Route::post(
    '/courses',
    [CourseController::class, 'store']
)->middleware([
    'auth:sanctum',
    'role:teacher',
    'throttle:authenticated-api',
]);


Route::put(
    '/courses/{course}',
    [CourseController::class, 'update']
)->middleware([
    'auth:sanctum',
    'role:teacher',
    'throttle:authenticated-api',
]);


Route::delete(
    '/courses/{course}',
    [CourseController::class, 'destroy']
)->middleware([
    'auth:sanctum',
    'role:teacher',
    'throttle:authenticated-api',
]);


Route::post(
    '/courses/{course}/publish',
    [CourseController::class, 'publish']
)->middleware([
    'auth:sanctum',
    'role:teacher',
    'throttle:authenticated-api',
]);


/*
|--------------------------------------------------------------------------
| Sections
|--------------------------------------------------------------------------
*/

Route::get(
    '/courses/{course}/sections',
    [SectionController::class, 'index']
)->middleware([
    'auth:sanctum',
    'course.enrolled',
    'throttle:authenticated-api',
]);


Route::post(
    '/courses/{course}/sections',
    [SectionController::class, 'store']
)->middleware([
    'auth:sanctum',
    'role:teacher',
    'throttle:authenticated-api',
]);


Route::put(
    '/courses/{course}/sections/{section}',
    [SectionController::class, 'update']
)->middleware([
    'auth:sanctum',
    'role:teacher',
    'throttle:authenticated-api',
]);


Route::delete(
    '/courses/{course}/sections/{section}',
    [SectionController::class, 'destroy']
)->middleware([
    'auth:sanctum',
    'role:teacher',
    'throttle:authenticated-api',
]);


/*
|--------------------------------------------------------------------------
| Lessons
|--------------------------------------------------------------------------
*/

Route::get(
    '/courses/{course}/sections/{section}/lessons',
    [LessonController::class, 'index']
)->middleware([
    'auth:sanctum',
    'course.enrolled',
    'throttle:authenticated-api',
]);


Route::post(
    '/courses/{course}/sections/{section}/lessons',
    [LessonController::class, 'store']
)->middleware([
    'auth:sanctum',
    'role:teacher',
    'throttle:authenticated-api',
]);


Route::put(
    '/courses/{course}/sections/{section}/lessons/{lesson}',
    [LessonController::class, 'update']
)->middleware([
    'auth:sanctum',
    'role:teacher',
    'throttle:authenticated-api',
]);


Route::delete(
    '/courses/{course}/sections/{section}/lessons/{lesson}',
    [LessonController::class, 'destroy']
)->middleware([
    'auth:sanctum',
    'role:teacher',
    'throttle:authenticated-api',
]);


/*
|--------------------------------------------------------------------------
| Lesson Videos
|--------------------------------------------------------------------------
*/

Route::post(
    '/courses/{course}/sections/{section}/lessons/{lesson}/video',
    [LessonVideoController::class, 'store']
)->middleware([
    'auth:sanctum',
    'role:teacher',
    'throttle:authenticated-api',
]);


Route::get(
    '/courses/{course}/sections/{section}/lessons/{lesson}/video',
    [LessonVideoController::class, 'show']
)->middleware([
    'auth:sanctum',
    'course.enrolled',
    'throttle:authenticated-api',
]);


/*
|--------------------------------------------------------------------------
| Lesson Progress
|--------------------------------------------------------------------------
*/

Route::post(
    '/courses/{course}/sections/{section}/lessons/{lesson}/complete',
    [LessonProgressController::class, 'complete']
)->middleware([
    'auth:sanctum',
    'course.enrolled',
    'throttle:authenticated-api',
]);


Route::get(
    '/courses/{course}/progress',
    [LessonProgressController::class, 'courseProgress']
)->middleware([
    'auth:sanctum',
    'course.enrolled',
    'throttle:authenticated-api',
]);


/*
|--------------------------------------------------------------------------
| Course Chat
|--------------------------------------------------------------------------
*/

Route::get(
    '/courses/{course}/messages',
    [CourseMessageController::class, 'index']
)->middleware([
    'auth:sanctum',
    'throttle:authenticated-api',
]);


Route::post(
    '/courses/{course}/messages',
    [CourseMessageController::class, 'store']
)->middleware([
    'auth:sanctum',
    'throttle:authenticated-api',
]);


/*
|--------------------------------------------------------------------------
| Course Access Codes
|--------------------------------------------------------------------------
*/

Route::get(
    '/admin/courses/{course}/access-codes',
    [CourseAccessCodeController::class, 'index']
)->middleware([
    'auth:sanctum',
    'role:admin',
    'throttle:authenticated-api',
]);


Route::post(
    '/admin/courses/{course}/access-codes',
    [CourseAccessCodeController::class, 'store']
)->middleware([
    'auth:sanctum',
    'role:admin',
    'throttle:authenticated-api',
]);


/*
|--------------------------------------------------------------------------
| Course Enrollment
|--------------------------------------------------------------------------
*/

Route::post(
    '/courses/enroll',
    [CourseEnrollmentController::class, 'enroll']
)->middleware([
    'auth:sanctum',
    'role:student',
    'throttle:authenticated-api',
]);


Route::get(
    '/my-courses',
    [CourseEnrollmentController::class, 'myCourses']
)->middleware([
    'auth:sanctum',
    'role:student',
    'throttle:authenticated-api',
]);