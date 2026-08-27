<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // يجب أن يكون المستخدم مسجل دخول
        if (!auth()->check()) {
            return redirect()->route('admin.login');
        }

        // ويجب أن يمتلك دور admin
        if (!auth()->user()->hasRole('admin')) {
            abort(403, 'غير مصرح لك بالدخول إلى لوحة الإدارة');
        }

        return $next($request);
    }
}