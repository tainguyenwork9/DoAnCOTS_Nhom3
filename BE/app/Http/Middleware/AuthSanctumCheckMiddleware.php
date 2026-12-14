<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AuthSanctumCheckMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if (! $u) {
            return response()->json(['status' => 0, 'message' => 'Vui lòng đăng nhập'], 401);
        }

        if ($u->trang_thai !== 'hoat_dong') {
            return response()->json(['status' => 0, 'message' => 'Tài khoản của bạn chưa được kích hoạt hoặc đang bị tạm khóa'], 403);
        }

        return $next($request);
    }
}
