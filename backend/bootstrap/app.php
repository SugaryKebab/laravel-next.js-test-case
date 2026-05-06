<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api:     __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Tum API isteklerini JSON olarak isle (Authenticate redirect'ini bypass eder)
        $middleware->api(prepend: [
            ForceJsonResponse::class,
        ]);

        // Route alias: ->middleware('admin')
        $middleware->alias([
            'admin' => EnsureAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (TokenExpiredException $e, Request $request) {
            return response()->json(['message' => 'Token suresi doldu'], 401);
        });

        $exceptions->render(function (TokenInvalidException $e, Request $request) {
            return response()->json(['message' => 'Gecersiz token'], 401);
        });

        $exceptions->render(function (JWTException $e, Request $request) {
            return response()->json(['message' => 'Token bulunamadi'], 401);
        });

        // Tum API rotalarinda token yoksa 401 JSON don (browser redirect yok)
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            return response()->json([
                'message' => 'Yetkisiz - JWT token gerekli',
            ], 401);
        });
    })
    ->create();
