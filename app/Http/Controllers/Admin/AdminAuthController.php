<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AdminAuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.auth.login');
    }

    public function sendOtp(Request $request)
    {
        $request->validate([
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $phone = trim($request->phone);

        $user = User::where('phone', $phone)->first();

        if (!$user || !$user->hasRole('admin')) {
            return back()
                ->withErrors([
                    'phone' => 'رقم الهاتف غير مسجل كحساب أدمن.',
                ])
                ->onlyInput('phone');
        }

        $rateLimitKey = 'admin-otp:' . $phone . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);

            return back()
                ->withErrors([
                    'phone' => "محاولات كثيرة. حاول مرة أخرى بعد {$seconds} ثانية.",
                ])
                ->onlyInput('phone');
        }

        RateLimiter::hit($rateLimitKey, 600);

        $otp = (string) random_int(100000, 999999);

        Cache::put(
            'admin_otp:' . $phone,
            hash('sha256', $otp),
            now()->addMinutes(5)
        );

        /*
         |----------------------------------------------------------
         | حالياً أثناء التطوير
         |----------------------------------------------------------
         | نخزن OTP في الـ log حتى نقدر نختبره.
         | لاحقاً نربطه بخدمة SMS.
         */
        logger()->info('Admin OTP generated', [
            'phone' => $phone,
            'otp' => $otp,
        ]);

        session([
            'admin_otp_phone' => $phone,
        ]);

        return redirect()
            ->route('admin.otp')
            ->with('success', 'تم إرسال رمز التحقق.');
    }

    public function showOtp()
    {
        if (!session('admin_otp_phone')) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth.otp');
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        $phone = session('admin_otp_phone');

        if (!$phone) {
            return redirect()
                ->route('admin.login')
                ->withErrors([
                    'phone' => 'انتهت جلسة تسجيل الدخول. حاول مرة أخرى.',
                ]);
        }

        $rateLimitKey = 'admin-otp-verify:' . $phone . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);

            return back()->withErrors([
                'otp' => "محاولات كثيرة. حاول مرة أخرى بعد {$seconds} ثانية.",
            ]);
        }

        RateLimiter::hit($rateLimitKey, 600);

        $storedOtpHash = Cache::get('admin_otp:' . $phone);

        if (
            !$storedOtpHash ||
            !hash_equals(
                $storedOtpHash,
                hash('sha256', $request->otp)
            )
        ) {
            return back()->withErrors([
                'otp' => 'رمز التحقق غير صحيح أو منتهي الصلاحية.',
            ]);
        }

        $user = User::where('phone', $phone)->first();

        if (!$user || !$user->hasRole('admin')) {
            return redirect()
                ->route('admin.login')
                ->withErrors([
                    'phone' => 'غير مصرح لهذا الحساب بالدخول.',
                ]);
        }

        Cache::forget('admin_otp:' . $phone);

        RateLimiter::clear($rateLimitKey);

        session()->forget('admin_otp_phone');

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}