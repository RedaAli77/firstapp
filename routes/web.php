<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\CourseAccessCodeController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\ChatController;

use App\Http\Middleware\AdminMiddleware;

/*
|--------------------------------------------------------------------------
| الصفحة الرئيسية
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Admin Dashboard Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | تسجيل دخول الأدمن
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/login',
            [AdminAuthController::class, 'showLogin']
        )->name('login');

        Route::post(
            '/send-otp',
            [AdminAuthController::class, 'sendOtp']
        )->name('send-otp');

        Route::get(
            '/otp',
            [AdminAuthController::class, 'showOtp']
        )->name('otp');

        Route::post(
            '/verify-otp',
            [AdminAuthController::class, 'verifyOtp']
        )->name('verify-otp');

        /*
        |--------------------------------------------------------------------------
        | المسارات المحمية
        |--------------------------------------------------------------------------
        */

        Route::middleware(
            AdminMiddleware::class
        )->group(function () {

            /*
            |--------------------------------------------------------------------------
            | Dashboard
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/',
                [DashboardController::class, 'index']
            )->name('dashboard');

            /*
            |--------------------------------------------------------------------------
            | Categories
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'categories',
                CategoryController::class
            )->except([
                'show',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Courses
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'courses',
                CourseController::class
            )->except([
                'show',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Students
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/students',
                [StudentController::class, 'index']
            )->name('students.index');

            /*
            |--------------------------------------------------------------------------
            | Teachers
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/teachers',
                [TeacherController::class, 'index']
            )->name('teachers.index');

            /*
            |--------------------------------------------------------------------------
            | Course Access Codes
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/access-codes',
                [
                    CourseAccessCodeController::class,
                    'index',
                ]
            )->name(
                'access-codes.index'
            );

            Route::post(
                '/access-codes',
                [
                    CourseAccessCodeController::class,
                    'store',
                ]
            )->name(
                'access-codes.store'
            );

            /*
            |--------------------------------------------------------------------------
            | Notifications
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/notifications',
                [
                    NotificationController::class,
                    'index',
                ]
            )->name(
                'notifications.index'
            );

            Route::post(
                '/notifications/send',
                [
                    NotificationController::class,
                    'send',
                ]
            )->name(
                'notifications.send'
            );

            /*
            |--------------------------------------------------------------------------
            | Chats
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/chats',
                [ChatController::class, 'index']
            )->name(
                'chats.index'
            );

            Route::get(
                '/chats/{course}',
                [ChatController::class, 'show']
            )->name(
                'chats.show'
            );

            /*
            |--------------------------------------------------------------------------
            | Logout
            |--------------------------------------------------------------------------
            */

            Route::post(
                '/logout',
                [AdminAuthController::class, 'logout']
            )->name(
                'logout'
            );
        });
    });