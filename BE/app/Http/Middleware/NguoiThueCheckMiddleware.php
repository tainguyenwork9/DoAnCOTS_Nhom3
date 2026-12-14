<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class NguoiThueCheckMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->vaiTro?->ten !== 'nguoi_thue') {
            return response()->json(['status' => 0, 'message' => 'Chỉ người thuê được sử dụng chức năng này'], 403);
        }

        return $next($request);
    }
}
