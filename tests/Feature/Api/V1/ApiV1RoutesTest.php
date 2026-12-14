<?php

declare(strict_types=1);

namespace LibreNMS\Tests\Feature\Api\V1;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\Factory\ResourceNameCollectionFactoryInterface;
use ApiPlatform\Metadata\Util\ReflectionClassRecursiveIterator;
use App\ApiResource\V1\ModelResource;
use App\State\Api\V1\ModelProvider;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Route;
use LibreNMS\Tests\TestCase;

/**
 * routes/api-v1.php lists the API Platform operations, they must match the resources.
 * API Platform only loads the classes it needs.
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

    public function testOnlyTheStateDirectoryIsLoaded(): void
    {
        // ApiPlatformDeferredProvider seeds this lookup, the vendor provider would load every class in app/
        $this->app->loadDeferredProviders();
        $classes = array_keys(ReflectionClassRecursiveIterator::getReflectionClassesFromDirectories([app_path()]));

        $this->assertContains(ModelProvider::class, $classes);
        $this->assertSame([], array_values(array_filter($classes, fn (string $class): bool => ! str_starts_with($class, 'App\\State\\Api\\'))));
    }

    /**
     * A related operation, such as /ports/{port}/device, names its parent's Eloquent relation:
     * a to-one relation for a single resource, a to-many one for a list. Its URI and route are
     * named after the relationship, and every to-one relationship has one.
     */
    public function testRelatedOperationsMatchTheirRelations(): void
    {
        $metadata = app(ResourceMetadataCollectionFactoryInterface::class);
        $toOne = [];
        $served = [];
        $related = 0;

        foreach (app(ResourceNameCollectionFactoryInterface::class)->create() as $resourceClass) {
            if (! is_a($resourceClass, ModelResource::class, true)) {
                continue;
            }

            foreach (array_keys($resourceClass::relationships()) as $name) {
                $this->assertTrue(property_exists($resourceClass, $name), "$resourceClass has a $name property");
                $toOne["$resourceClass $name"] = true;
            }

            foreach ($metadata->create($resourceClass) as $resource) {
                foreach ($resource->getOperations() ?? [] as $operation) {
                    assert($operation instanceof HttpOperation);
                    foreach ($operation->getUriVariables() ?? [] as $link) {
                        $parent = $link->getFromClass();
                        if ($parent === $resourceClass && $link->getFromProperty() === null) {
                            continue;
                        }

                        assert(is_a($parent, ModelResource::class, true));
                        $name = (string) $link->getFromProperty();
                        $relation = new ($parent::model())()->$name();
                        $description = "{$operation->getName()} $parent $name";
                        $related++;

                        $this->assertInstanceOf($resourceClass::model(), $relation->getRelated(), "Related model of $description");
                        $this->assertSame($operation instanceof CollectionOperationInterface, ! $relation instanceof BelongsTo && ! $relation instanceof HasOne, "Cardinality of $description");
                        $this->assertStringEndsWith('/' . Str::kebab($name), (string) $operation->getUriTemplate(), "URI of $description");
                        $this->assertStringEndsWith(".$name", (string) $operation->getName(), "Route name of $description");
                        $served["$parent $name"] = true;
                    }
                }
            }
        }

        $this->assertGreaterThan(0, $related);
        $this->assertSame([], array_keys(array_diff_key($toOne, $served)), 'to-one relationships without a related operation');
    }
}
