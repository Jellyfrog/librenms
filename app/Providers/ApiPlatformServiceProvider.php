<?php

namespace App\Providers;

use ApiPlatform\Laravel\ApiPlatformProvider;

/**
 * API Platform without its own routes: its entrypoint, documentation and JSON-LD
 * context routes are not part of the v1 API. routes/api-v1.php registers the
 * resource operations, inside the v1 middleware and authentication.
 */
class ApiPlatformServiceProvider extends ApiPlatformProvider
{
    protected function loadRoutesFrom($path): void
    {
    }
}
