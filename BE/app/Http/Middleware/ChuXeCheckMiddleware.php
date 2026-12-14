<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ChuXeCheckMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->vaiTro?->ten !== 'chu_xe') {
            return response()->json(['status' => 0, 'message' => 'Chỉ chủ xe được sử dụng chức năng này'], 403);
        }

        return $next($request);
    }
}
