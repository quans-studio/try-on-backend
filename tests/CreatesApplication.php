<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    public function createApplication(): Application
    {
        $app = require __DIR__ . '/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        config(['media-library.disk_name' => 'tmp-for-tests']);
        config(['media-library.temporary_directory_path' => storage_path('app/tmp-for-tests')]);
        config(['filament.default_filesystem_disk' => 'tmp-for-tests']);

        return $app;
    }
}
