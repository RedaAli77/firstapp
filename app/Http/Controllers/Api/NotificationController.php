<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class NotificationController extends Controller
{
    /**
     * عرض إشعارات المستخدم الحالي.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Authentication
        |--------------------------------------------------------------------------
        */

        if (!$user) {
            return response()->json([
                'message' => 'يجب تسجيل الدخول أولاً.',
            ], 401);
        }

        /*
        |--------------------------------------------------------------------------
        | Pagination Validation
        |--------------------------------------------------------------------------
        */

        $validator = Validator::make(
            $request->all(),
            [
                'page' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'per_page' => [
                    'nullable',
                    'integer',
                    'min:1',
                    'max:50',
                ],
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات Pagination غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $perPage = (int) $request->input(
            'per_page',
            15
        );

        /*
        |--------------------------------------------------------------------------
        | Notifications
        |--------------------------------------------------------------------------
        */

        $notifications = NotificationLog::query()
            ->where(function ($query) use ($user) {

                /*
                |--------------------------------------------------------------
                | إشعارات موجهة للمستخدم نفسه
                |--------------------------------------------------------------
                */

                $query->where(
                    'user_id',
                    $user->id
                );

                /*
                |--------------------------------------------------------------
                | إشعارات جميع الطلاب
                |--------------------------------------------------------------
                */

                if ($user->role === 'student') {
                    $query->orWhere(
                        'target_type',
                        'all_students'
                    );
                }

                /*
                |--------------------------------------------------------------
                | إشعارات جميع المدرسين
                |--------------------------------------------------------------
                */

                if ($user->role === 'teacher') {
                    $query->orWhere(
                        'target_type',
                        'all_teachers'
                    );
                }
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | Response
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'message' => 'تم جلب الإشعارات بنجاح.',
            'data' => $notifications,
        ]);
    }
}