<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OtpRateLimitTest extends TestCase
{
    use RefreshDatabase;

    /**
     * إنشاء رقم هاتف مختلف لكل تشغيل للاختبار.
     */
    private function uniquePhone(): string
    {
        return '07' . random_int(
            100000000,
            999999999
        );
    }

    /**
     * إرسال OTP يتوقف بعد تجاوز الحد المسموح.
     */
    public function test_send_otp_is_rate_limited(): void
    {
        $phone = $this->uniquePhone();

        // أول 5 طلبات مسموحة
        for ($i = 1; $i <= 5; $i++) {
            $response = $this->postJson(
                '/api/auth/send-otp',
                [
                    'phone' => $phone,
                ]
            );

            $response->assertStatus(200);
        }

        // الطلب السادس يجب أن يُرفض
        $response = $this->postJson(
            '/api/auth/send-otp',
            [
                'phone' => $phone,
            ]
        );

        $response->assertStatus(429);
    }

    /**
     * التحقق من OTP يتوقف بعد تجاوز الحد المسموح.
     */
    public function test_verify_otp_is_rate_limited(): void
    {
        $phone = $this->uniquePhone();

        // أول 10 محاولات تصل إلى Controller
        // والـ OTP خاطئ، لذلك ترجع 422.
        for ($i = 1; $i <= 10; $i++) {
            $response = $this->postJson(
                '/api/auth/verify-otp',
                [
                    'phone' => $phone,
                    'otp' => '111111',
                ]
            );

            $response->assertStatus(422);
        }

        // المحاولة رقم 11 يجب أن يوقفها Rate Limiter.
        $response = $this->postJson(
            '/api/auth/verify-otp',
            [
                'phone' => $phone,
                'otp' => '111111',
            ]
        );

        $response->assertStatus(429);
    }
}