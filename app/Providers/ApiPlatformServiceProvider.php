<?php

namespace App\Providers;

use ApiPlatform\JsonApi\Serializer\CollectionNormalizer as JsonApiCollectionNormalizer;
use ApiPlatform\Laravel\ApiPlatformProvider;
use App\State\Api\V1\CollectionNormalizer;

/**
 * API Platform without its own routes: its entrypoint, documentation and JSON-LD
 * context routes are not part of the v1 API. routes/api-v1.php registers the
 * resource operations, inside the v1 middleware and authentication.
 */
class ApiPlatformServiceProvider extends ApiPlatformProvider
{
    public function register(): void
    {
        parent::register();

        $this->app->extend(JsonApiCollectionNormalizer::class, fn (JsonApiCollectionNormalizer $normalizer): CollectionNormalizer => new CollectionNormalizer($normalizer));
    }

    protected function loadRoutesFrom($path): void
    {
    }
}
