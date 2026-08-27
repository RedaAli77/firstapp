<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Send OTP
        |--------------------------------------------------------------------------
        |
        | 5 طلبات في الدقيقة لكل رقم هاتف + IP.
        |
        */

        RateLimiter::for('otp-send', function (Request $request) {
            $phone = (string) $request->input(
                'phone',
                'unknown'
            );

            return Limit::perMinute(5)
                ->by(
                    'otp-send:'
                    . $phone
                    . ':'
                    . $request->ip()
                );
        });

        /*
        |--------------------------------------------------------------------------
        | Verify OTP
        |--------------------------------------------------------------------------
        |
        | 10 محاولات في الدقيقة لكل رقم هاتف + IP.
        |
        */

        RateLimiter::for('otp-verify', function (Request $request) {
            $phone = (string) $request->input(
                'phone',
                'unknown'
            );

            return Limit::perMinute(10)
                ->by(
                    'otp-verify:'
                    . $phone
                    . ':'
                    . $request->ip()
                );
        });

        /*
        |--------------------------------------------------------------------------
        | Public API
        |--------------------------------------------------------------------------
        |
        | للـ APIs العامة التي لا تحتاج تسجيل دخول.
        |
        | مثال:
        | GET /api/courses
        |
        | نحدد 60 طلب بالدقيقة لكل IP.
        |
        */

        RateLimiter::for('public-api', function (Request $request) {
            return Limit::perMinute(60)
                ->by(
                    'public-api:'
                    . $request->ip()
                );
        });

        /*
        |--------------------------------------------------------------------------
        | Authenticated API
        |--------------------------------------------------------------------------
        |
        | 120 طلب بالدقيقة.
        |
        | للمستخدم المسجل نعتمد على user id.
        | وإذا لم يوجد مستخدم نرجع إلى IP.
        |
        */

        RateLimiter::for(
            'authenticated-api',
            function (Request $request) {
                $identifier =
                    $request->user()?->id
                    ?? $request->ip();

                return Limit::perMinute(120)
                    ->by(
                        'authenticated-api:'
                        . $identifier
                    );
            }
        );
    }
}