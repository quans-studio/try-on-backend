<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Laravel\Telescope\IncomingEntry;
use Laravel\Telescope\Telescope;
use Laravel\Telescope\TelescopeApplicationServiceProvider;

final class TelescopeServiceProvider extends TelescopeApplicationServiceProvider
{
    public function register(): void
    {
        Telescope::night();

        $this->hideSensitiveRequestDetails();

        Telescope::filter(static function (IncomingEntry $entry) {
            return !App::isProduction() ||
                $entry->isReportableException() ||
                $entry->isFailedRequest() ||
                $entry->isFailedJob() ||
                $entry->isScheduledTask() ||
                $entry->hasMonitoredTag();
        });
    }

    protected function hideSensitiveRequestDetails(): void
    {
        if (!App::isProduction()) {
            return;
        }

        Telescope::hideRequestParameters(['_token']);

        Telescope::hideRequestHeaders([
            'cookie',
            'x-csrf-token',
            'x-xsrf-token',
        ]);
    }

    /**
     * Override auth check. Gate-only authorization.
     */
    protected function authorization(): void
    {
        $this->gate();

        Telescope::auth(static function (Request $request) {
            return Gate::check('viewTelescope', [$request->user()]);
        });
    }

    /**
     * Register gate for Telescope access.
     */
    protected function gate(): void
    {
        Gate::define('viewTelescope', static function (?Authenticatable $user = null) {
            return App::isLocal() || $user instanceof User;
        });
    }
}
