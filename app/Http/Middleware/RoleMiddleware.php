<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * التحقق من صلاحية المستخدم حسب الدور.
     */
    public function handle(
        Request $request,
        Closure $next,
        ...$roles
    ): Response {
        // التأكد من أن المستخدم مسجل الدخول
        if (!$request->user()) {
            return response()->json([
                'message' => 'غير مصرح لك. يجب تسجيل الدخول أولًا.',
            ], 401);
        }

        // التحقق من أن دور المستخدم مسموح
        if (!in_array($request->user()->role, $roles, true)) {
            return response()->json([
                'message' => 'ليس لديك صلاحية للوصول إلى هذا المورد.',
            ], 403);
        }

        return $next($request);
    }
}