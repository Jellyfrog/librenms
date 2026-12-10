<?php

namespace LibreNMS\Tests\Feature\Api\V1;

use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\Factory\ResourceNameCollectionFactoryInterface;
use Illuminate\Support\Facades\Route;
use LibreNMS\Tests\TestCase;

/**
 * routes/api-v1.php lists the API Platform operations, they must match the resources.
 */
final class ApiV1RoutesTest extends TestCase
{
    public function testEveryOperationHasItsRoute(): void
    {
        $operations = [];
        $metadata = app(ResourceMetadataCollectionFactoryInterface::class);
        foreach (app(ResourceNameCollectionFactoryInterface::class)->create() as $resourceClass) {
            if (! str_starts_with($resourceClass, 'App\\ApiResource\\V1\\')) {
                continue; // API Platform's own error resources
            }

            foreach ($metadata->create($resourceClass) as $resource) {
                foreach ($resource->getOperations() ?? [] as $operation) {
                    $this->assertInstanceOf(HttpOperation::class, $operation);
                    $operations[$operation->getName()] = $operation->getMethod() . ' api/v1' . $operation->getUriTemplate() . ' ' . $resourceClass;
                }
            }
        }

        $routes = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (isset($route->defaults['_api_operation_name'])) {
                $routes[$route->getName()] = $route->methods()[0] . ' ' . $route->uri() . ' ' . $route->defaults['_api_resource_class'];
                $this->assertSame($route->getName(), $route->defaults['_api_operation_name']);
            }
        }

        ksort($operations);
        ksort($routes);
        $this->assertNotEmpty($operations);
        $this->assertSame($operations, $routes);
    }
}
