<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AuthOtpTest extends TestCase
{
    use RefreshDatabase;

    /**
     * إرسال OTP يخزن رمزًا من 6 أرقام في الكاش.
     */
    public function test_send_otp_stores_six_digit_code_in_cache(): void
    {
        $phone = '07700000001';

        $response = $this->postJson(
            '/api/auth/send-otp',
            [
                'phone' => $phone,
            ]
        );

        $response
            ->assertStatus(200)
            ->assertJson([
                'message' => 'تم إرسال رمز التحقق.',
            ]);

        $otp = Cache::get(
            'otp:' . $phone
        );

        $this->assertNotNull($otp);

        $this->assertMatchesRegularExpression(
            '/^\d{6}$/',
            (string) $otp
        );
    }

    /**
     * OTP الصحيح يسجل دخول المستخدم ويصدر Token.
     */
    public function test_valid_otp_logs_existing_user_in(): void
    {
        $user = User::factory()->create([
            'phone' => '07700000002',
            'role' => 'student',
        ]);

        Cache::put(
            'otp:' . $user->phone,
            '123456',
            now()->addMinutes(5)
        );

        $response = $this->postJson(
            '/api/auth/verify-otp',
            [
                'phone' => $user->phone,
                'otp' => '123456',
            ]
        );

        $response
            ->assertStatus(200)
            ->assertJson([
                'message' => 'تم تسجيل الدخول بنجاح.',
                'token_type' => 'Bearer',
                'user' => [
                    'id' => $user->id,
                    'phone' => $user->phone,
                    'role' => 'student',
                ],
            ])
            ->assertJsonStructure([
                'token',
                'expires_at',
                'user',
            ]);

        $this->assertNull(
            Cache::get(
                'otp:' . $user->phone
            )
        );
    }

    /**
     * OTP لا يمكن استخدامه مرة ثانية بعد نجاحه.
     */
    public function test_otp_cannot_be_reused_after_successful_login(): void
    {
        $user = User::factory()->create([
            'phone' => '07700000003',
            'role' => 'student',
        ]);

        Cache::put(
            'otp:' . $user->phone,
            '654321',
            now()->addMinutes(5)
        );

        $firstResponse = $this->postJson(
            '/api/auth/verify-otp',
            [
                'phone' => $user->phone,
                'otp' => '654321',
            ]
        );

        $firstResponse->assertStatus(200);

        $secondResponse = $this->postJson(
            '/api/auth/verify-otp',
            [
                'phone' => $user->phone,
                'otp' => '654321',
            ]
        );

        $secondResponse
            ->assertStatus(422)
            ->assertJson([
                'message' => 'رمز التحقق غير صحيح أو منتهي الصلاحية.',
            ]);
    }

    /**
     * OTP الخاطئ لا يسمح بتسجيل الدخول.
     */
    public function test_invalid_otp_is_rejected(): void
    {
        $user = User::factory()->create([
            'phone' => '07700000004',
            'role' => 'student',
        ]);

        Cache::put(
            'otp:' . $user->phone,
            '111111',
            now()->addMinutes(5)
        );

        $response = $this->postJson(
            '/api/auth/verify-otp',
            [
                'phone' => $user->phone,
                'otp' => '999999',
            ]
        );

        $response
            ->assertStatus(422)
            ->assertJson([
                'message' => 'رمز التحقق غير صحيح أو منتهي الصلاحية.',
            ]);
    }
}