<?php

use App\Http\Middleware\ForceAcceptApplicationJson;
use App\Http\Middleware\HandleEmailAttribute;
use App\Http\Middleware\SanctumGuardMiddleware;
use App\Http\Middleware\ValidateApiClientKey;
use App\Support\Helpers\Boilerplate;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $trustedProxies = (string) env('TRUSTED_PROXIES', '*');
        $middleware->trustProxies(
            at: $trustedProxies === '' || $trustedProxies === '*'
                ? '*'
                : array_values(array_filter(array_map(
                    static fn (string $ip): string => trim($ip),
                    explode(',', $trustedProxies),
                ))),
        );

        $middleware->prependToGroup('api', [
            ValidateApiClientKey::class,
        ]);

        $middleware->appendToGroup('api', [
            HandleEmailAttribute::class,
            ForceAcceptApplicationJson::class,
            SanctumGuardMiddleware::class,
        ]);

        $middleware->redirectGuestsTo('');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        Integration::handles($exceptions);

        (new Boilerplate)
            ->configureRenderJson($exceptions)
            ->configureRenderView($exceptions)
            ->configureNotFoundException($exceptions);
    })
    ->create();
