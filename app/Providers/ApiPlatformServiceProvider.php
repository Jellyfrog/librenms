<?php

namespace App\Providers;

use ApiPlatform\JsonApi\Serializer\ItemNormalizer as JsonApiItemNormalizer;
use ApiPlatform\Laravel\ApiPlatformProvider;
use ApiPlatform\Laravel\Routing\SkolemIriConverter;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Event;
use Symfony\Contracts\Service\ResetInterface;

/**
 * API Platform without its own routes: its entrypoint, documentation and JSON-LD
 * context routes are not part of the v1 API. routes/api-v1.php registers the
 * resource operations, inside the v1 middleware and authentication.
 */
class ApiPlatformServiceProvider extends ApiPlatformProvider
{
    public function boot(): void
    {
        Event::listen(RequestHandled::class, function (): void {
            $this->app->make(SkolemIriConverter::class)->reset();

            if ($this->app->resolved(JsonApiItemNormalizer::class) && ($normalizer = $this->app->make(JsonApiItemNormalizer::class)) instanceof ResetInterface) {
                $normalizer->reset();
            }
        });
    }
}
