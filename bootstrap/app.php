<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'super.admin' => \App\Http\Middleware\SuperAdminMiddleware::class,
            'order.manager' => \App\Http\Middleware\OrderManagerMiddleware::class,
            'support.agent' => \App\Http\Middleware\SupportMiddleware::class,
            'delivery.partner' => \App\Http\Middleware\DeliveryPartnerMiddleware::class,
            'marketing.staff' => \App\Http\Middleware\MarketingMiddleware::class,
            'guest.admin' => \App\Http\Middleware\RedirectIfAdmin::class,
            'profile.setup' => \App\Http\Middleware\CheckProfileSetup::class,
            'seller' => \App\Http\Middleware\SellerMiddleware::class,
        ]);

        $middleware->prepend(\App\Http\Middleware\EnsureDomainIsolation::class);
        $middleware->prepend(\App\Http\Middleware\EnterpriseFirewall::class);
        $middleware->append(\App\Http\Middleware\CheckBlockedStatus::class);
        $middleware->append(\App\Http\Middleware\AddSecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Global exception handling for API routes
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unauthenticated.',
                    ], 401);
                }

                if ($e instanceof \Illuminate\Validation\ValidationException) {
                    return response()->json([
                        'success' => false,
                        'message' => $e->getMessage() ?: 'The given data was invalid.',
                        'errors'  => $e->errors(),
                    ], 422);
                }

                // Common API error formats
                if ($e instanceof NotFoundHttpException) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Resource not found.'
                    ], 404);
                }

                if ($e instanceof AccessDeniedHttpException) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unauthorized action.'
                    ], 403);
                }

                $statusCode = $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface
                    ? $e->getStatusCode()
                    : 500;

                $message = ($statusCode >= 500 && !config('app.debug'))
                    ? 'Internal Server Error.'
                    : ($e->getMessage() ?: 'Internal Server Error.');

                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'errors' => config('app.debug') ? [
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                        'trace' => $e->getTrace()
                    ] : []
                ], $statusCode);
            }
        });
    })->create();
