<?php

namespace App\Http\Controllers;

use App\Support\PhanHoiApi;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

abstract class Controller
{
    use AuthorizesRequests;

    protected function ok(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        return PhanHoiApi::success($data, $message, $status);
    }

    /** Dùng cho các API trong hợp đồng mà người phụ trách chưa làm. */
    protected function notImplemented(string $pb): JsonResponse
    {
        return PhanHoiApi::error(__('API của :pb chưa được cài đặt.', ['pb' => $pb]), 501);
    }
}
