<?php

namespace App\Providers;

use App\Support\Mixin\CarbonMixin;
use Illuminate\Support\ServiceProvider;

final class MixinServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        CarbonMixin::registerMacros();
    }
}
