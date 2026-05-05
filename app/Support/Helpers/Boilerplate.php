<?php

namespace App\Support\Helpers;

use App\Exceptions\ApplicationLogicException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Sentry;
use Sentry\Event;
use Sentry\EventHint;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

final class Boilerplate
{
    /**
     * Configure the application's models.
     */
    public function configureModels(): self
    {
        Model::shouldBeStrict();

        return $this;
    }

    /**
     * Configure the application's commands.
     */
    public function configureCommands(): self
    {
        DB::prohibitDestructiveCommands(App::isProduction());

        return $this;
    }

    /**
     * Configure the application's rate limiting.
     */
    public function configureRateLimiting(): self
    {
        RateLimiter::for('api', static function (Request $request) {
            $maxAttempts = App::isProduction() ? 100 : 200;

            return Limit::perMinute($maxAttempts)->by($request->user()->id ?? $request->ip());
        });

        RateLimiter::for('orders-store', static function (Request $request) {
            return Limit::perMinute(1)->by($request->ip());
        });

        return $this;
    }

    public function logLongDbQuery(int $ms = 1000): self
    {
        if (App::isProduction()) {
            return $this;
        }

        DB::listen(static function (QueryExecuted $query) use ($ms) {
            if ($query->time < $ms) {
                return;
            }

            Log::warning(
                "An individual database query exceeded {$ms} millisecond.",
                ['sql' => $query->sql]
            );
        });

        return $this;
    }

    public function enforceAppSchema(): self
    {
        /**
         * @var string $appUrl
         */
        $appUrl = config('app.url', 'http://localhost');

        $schema = str_contains($appUrl, 'https://')
            ? 'https'
            : 'http';

        URL::forceScheme($schema);

        return $this;
    }

    /**
     * Configure the images for filament.
     */
    public function enforceForwardedProto(): self
    {
        /**
         * @var string $appUrl
         */
        $appUrl = config('app.url', 'http://localhost');

        // Filament file upload will not work without this
        if (preg_match('/^https:\/\//m', $appUrl)) {
            $param = request()->header('X-Forwarded-Proto', 'https') === 'https'
                ? 'on'
                : 'off';

            request()
                ->server
                ->set('HTTPS', $param);
        }

        return $this;
    }

    public function requestWantsJson(Request $request): bool
    {
        return $request->is('api/*') || $request->expectsJson();
    }

    public function configureRenderJson(Exceptions $exceptions): self
    {
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e) {
            return $this->requestWantsJson($request);
        });

        return $this;
    }

    /**
     * Must be depended on APP_DEBUG, same as default exception handler.
     * - true -> debug view with trace info
     * - false -> production application-logic-exception view
     */
    public function configureRenderView(Exceptions $exceptions): self
    {
        if (!App::hasDebugModeEnabled()) {
            $exceptions->render(function (ApplicationLogicException $e, Request $request) {
                return response()->view(
                    'application-logic-exception',
                    data: [
                        'title' => $e->getMessage(),
                        'message' => $e->getMessage(),
                        'code' => $e->getCode(),
                    ],
                    status: $e->getCode()
                );
            });
        }

        return $this;
    }

    /**
     * Configure not found response for api.
     */
    public function configureNotFoundException(Exceptions $exceptions): self
    {
        $exceptions->renderable(function (NotFoundHttpException $e, Request $request) {
            if ($this->requestWantsJson($request)) {
                $data = [];
                $data['message'] = __('api.base.not_found');

                if (App::hasDebugModeEnabled()) {
                    $data = array_merge(
                        $data,
                        [
                            'exception' => $e::class,
                            'file' => $e->getFile(),
                            'line' => $e->getLine(),
                        ]
                    );
                }

                return response()->json(
                    $data,
                    Response::HTTP_NOT_FOUND
                );
            }
        });

        return $this;
    }

    /**
     * Configure the application's sentry.
     */
    public function callSentry(Throwable $e): void
    {
        if (config('sentry.environment', 'local') !== 'local'
            && app()->bound('sentry')
        ) {
            Sentry\captureException($e);
        }
    }

    public static function sentryBeforeSend(Event $event, ?EventHint $hint): ?Event
    {
        return $hint?->exception instanceof ApplicationLogicException && $hint->exception->getCode() === 422
            ? null
            : $event;
    }
}
