<?php

use ApiPlatform\Laravel\ApiPlatformMiddleware;
use ApiPlatform\Laravel\Controller\ApiPlatformController;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\Factory\ResourceNameCollectionFactoryInterface;
use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| API v1 Routes
|--------------------------------------------------------------------------
|
| Served under /api/v1, named api.v1.* and wrapped in the api.v1
| middleware group (see bootstrap/app.php). Document the routes in
| resources/openapi/v1.yaml.
|
| Resources are API Platform resources in app/ApiResource/V1, each of their
| operations is a route here. Operation names are the full route names.
|
*/

Route::get('health', V1\HealthController::class)->middleware('throttle:60,1')->name('health');

Route::middleware(['auth:sanctum', 'can:api.access'])->group(function (): void {
    Route::get('system', V1\SystemController::class)->name('system');

    $metadata = app(ResourceMetadataCollectionFactoryInterface::class);
    foreach (app(ResourceNameCollectionFactoryInterface::class)->create() as $resourceClass) {
        if (! str_starts_with($resourceClass, 'App\\ApiResource\\V1\\')) {
            continue; // API Platform's own error resources
        }

        foreach ($metadata->create($resourceClass) as $resource) {
            foreach ($resource->getOperations() ?? [] as $operation) {
                Route::addRoute($operation->getMethod(), ltrim((string) $operation->getUriTemplate(), '/'), ApiPlatformController::class)
                    ->name(Str::after((string) $operation->getName(), 'api.v1.'))
                    ->setDefaults(['_api_operation_name' => $operation->getName(), '_api_resource_class' => $operation->getClass()])
                    ->middleware(ApiPlatformMiddleware::class . ':' . $operation->getName());
            }
        }
    }
});
