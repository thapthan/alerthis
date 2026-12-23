<?php

use App\Http\Middleware\AlertThisWebAccess;
use App\Http\Middleware\ExternalSystemToken;
use App\Http\Middleware\NoStoreResponse;
use App\Http\Middleware\TthisShopInternalAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'no-store' => NoStoreResponse::class,
            'alertthis.web' => AlertThisWebAccess::class,
            'external-system' => ExternalSystemToken::class,
            'tthisshop.internal' => TthisShopInternalAccess::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'internal/tthisshop/media/products/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
