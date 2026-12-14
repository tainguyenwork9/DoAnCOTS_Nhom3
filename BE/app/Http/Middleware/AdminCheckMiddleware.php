<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminCheckMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->vaiTro?->ten !== 'admin') {
            return response()->json(['status' => 0, 'message' => 'Bạn không có quyền thực hiện chức năng này'], 403);
        }

        return $next($request);
    }
}
