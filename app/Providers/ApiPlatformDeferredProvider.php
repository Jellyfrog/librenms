<?php

namespace App\Providers;

use ApiPlatform\Laravel\ApiPlatformDeferredProvider as BaseProvider;
use ApiPlatform\Metadata\Util\ReflectionClassRecursiveIterator;
use ReflectionProperty;

/**
 * API Platform autoconfigures the providers, filters and extensions it finds in app/,
 * by loading every class there, on every API request and every console command.
 * Only app/State/Api has any, so it is the only directory loaded.
 */
class ApiPlatformDeferredProvider extends BaseProvider
{
    public function register(): void
    {
        // the iterator caches the classes of a directory list, the parent scans app/
        $classes = ReflectionClassRecursiveIterator::getReflectionClassesFromDirectories([app_path('State/Api')]);
        $cache = new ReflectionProperty(ReflectionClassRecursiveIterator::class, 'localCache');
        $cache->setValue(null, [hash('xxh3', app_path()) => $classes] + ($cache->isInitialized() ? $cache->getValue() : []));

        parent::register();
    }
}
