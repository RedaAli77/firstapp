<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeviceTokenController extends Controller
{
    /**
     * تسجيل أو تحديث Device Token للمستخدم الحالي.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'token' => [
                'required',
                'string',
                'max:4096',
            ],
            'platform' => [
                'nullable',
                'string',
                'in:android,ios,web',
            ],
            'device_name' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات الجهاز غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $deviceToken = DeviceToken::updateOrCreate(
            [
                'token' => $request->token,
            ],
            [
                'user_id' => $user->id,
                'platform' => $request->platform,
                'device_name' => $request->device_name,
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'تم تسجيل Device Token بنجاح.',
            'data' => $deviceToken,
        ]);
    }

    /**
     * حذف Device Token عند تسجيل الخروج من الجهاز.
     */
    public function destroy(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'token' => [
                'required',
                'string',
                'max:4096',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Device Token غير صالح.',
                'errors' => $validator->errors(),
            ], 422);
        }

        DeviceToken::query()
            ->where('user_id', $request->user()->id)
            ->where('token', $request->token)
            ->delete();

        return response()->json([
            'message' => 'تم حذف Device Token بنجاح.',
        ]);
    }
}