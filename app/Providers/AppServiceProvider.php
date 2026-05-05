<?php

namespace App\Providers;

use App\Models\Orders\Order;
use App\Models\User;
use App\Support\Helpers\Boilerplate;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (
            !$this->app->isProduction()
            && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)
        ) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    public function boot(): void
    {
        (new Boilerplate)
            ->enforceAppSchema()
            ->configureModels()
            ->configureCommands()
            ->configureRateLimiting()
            ->enforceForwardedProto()
            ->logLongDbQuery();

        Relation::enforceMorphMap([
            'order' => Order::class,
            'user' => User::class,
        ]);
    
        $this->registerCustomPrismProviders();
    }

    protected function registerCustomPrismProviders(): void
    {
        /** @var \Prism\Prism\PrismManager $prismManager */
        $prismManager = $this->app->make('prism-manager');
        $prismManager->extend('openrouter-image', function ($app, $config) {
            return new \App\Support\Prism\Providers\OpenRouterImage\OpenRouterImage(
                apiKey: $config['api_key'] ?? '',
                url: $config['url'] ?? 'https://openrouter.ai/api/v1',
                httpReferer: $config['site']['http_referer'] ?? null,
                xTitle: $config['site']['x_title'] ?? null,
            );
        });
    }
}
