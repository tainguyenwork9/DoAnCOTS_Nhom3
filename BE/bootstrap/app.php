<?php

use App\Http\Middleware\AdminCheckMiddleware;
use App\Http\Middleware\AuthSanctumCheckMiddleware;
use App\Http\Middleware\ChuXeCheckMiddleware;
use App\Http\Middleware\NguoiThueCheckMiddleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withBroadcasting(__DIR__.'/../routes/channels.php', ['prefix' => 'api', 'middleware' => ['api', 'auth:sanctum']])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['auth.sanctum.check' => AuthSanctumCheckMiddleware::class, 'admin.check' => AdminCheckMiddleware::class, 'chuxe.check' => ChuXeCheckMiddleware::class, 'nguoithue.check' => NguoiThueCheckMiddleware::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $r) => $r->is('api/*') || $r->expectsJson());
        $exceptions->render(fn (ValidationException $e, Request $r) => $r->is('api/*') ? response()->json(['status' => 0, 'message' => 'Dữ liệu không hợp lệ', 'errors' => $e->errors()], 422) : null);
        $exceptions->render(fn (AuthenticationException $e, Request $r) => $r->is('api/*') ? response()->json(['status' => 0, 'message' => 'Vui lòng đăng nhập', 'errors' => []], 401) : null);
        $exceptions->render(fn (NotFoundHttpException $e, Request $r) => $r->is('api/*') ? response()->json(['status' => 0, 'message' => 'Không tìm thấy dữ liệu', 'errors' => []], 404) : null);
    })->create();
