<?php

use App\Exceptions\ApiException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*'); // di belakang Cloudflare Tunnel
        // Web (domain sendiri) login lewat sesi cookie Sanctum; app memakai token Bearer.
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            [$status, $code, $message, $fields] = match (true) {
                $e instanceof ApiException => [$e->status, $e->errorCode, $e->getMessage(), $e->fields],
                $e instanceof ValidationException => [422, 'validation_failed', 'Data yang dikirim belum benar.', $e->errors()],
                $e instanceof AuthenticationException => [401, 'unauthenticated', 'Silakan masuk dulu.', []],
                $e instanceof AuthorizationException, $e instanceof AccessDeniedHttpException => [403, 'forbidden', 'Anda tidak berhak mengakses ini.', []],
                $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => [404, 'not_found', 'Data tidak ditemukan.', []],
                $e instanceof TokenMismatchException => [419, 'csrf_mismatch', 'Sesi kedaluwarsa. Muat ulang halaman.', []],
                $e instanceof ThrottleRequestsException => [429, 'too_many_requests', 'Terlalu sering. Coba lagi nanti.', []],
                default => null,
            } ?? [null, null, null, null];

            if ($status === null) {
                return null; // biarkan Laravel menangani (500 + log)
            }

            return response()->json(['error' => array_filter([
                'code' => $code,
                'message' => $message,
                'fields' => $fields ?: null,
                'request_id' => $request->header('X-Request-Id') ?: (string) Str::ulid(),
            ])], $status, $e instanceof ThrottleRequestsException ? $e->getHeaders() : []);
        });
    })->create();
