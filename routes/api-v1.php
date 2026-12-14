<?php

use ApiPlatform\Laravel\ApiPlatformMiddleware;
use ApiPlatform\Laravel\Controller\ApiPlatformController;
use App\ApiResource\V1;
use App\Http\Controllers\Api\V1 as Controllers;
use App\Http\Middleware\ValidateResourceRequest;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 Routes
|--------------------------------------------------------------------------
|
| Served under /api/v1, named api.v1.* and wrapped in the api.v1
| middleware group (see bootstrap/app.php). Document the routes in
| resources/openapi/v1.yaml.
|
| Resources are API Platform resources in app/ApiResource/V1. Each of their
| operations is a route here, with the operation name as the full route name.
| They are listed rather than read from the resource metadata, which is too slow
| to build on every boot. ApiV1RoutesTest checks they match. Their query parameters
| are validated before API Platform reads them.
|
*/

Route::get('health', Controllers\HealthController::class)->middleware('throttle:60,1')->name('health');

Route::middleware(['auth:sanctum', 'can:api.access'])->group(function (): void {
    Route::get('system', Controllers\SystemController::class)->name('system');

    $resource = function (string $uri, string $name, string $resourceClass): void {
        Route::get($uri, ApiPlatformController::class)
            ->name($name)
            ->setDefaults(['_api_operation_name' => "api.v1.$name", '_api_resource_class' => $resourceClass])
            ->middleware([ValidateResourceRequest::class, ApiPlatformMiddleware::class . ":api.v1.$name"]);
    };

    $resource('devices', 'devices.index', V1\Device::class);
    $resource('devices/{device}', 'devices.show', V1\Device::class);
    $resource('devices/{device}/location', 'devices.location', V1\Location::class);
    $resource('devices/{device}/ports', 'devices.ports', V1\Port::class);
    $resource('devices/{device}/groups', 'devices.groups', V1\DeviceGroup::class);

    $resource('device-groups', 'device-groups.index', V1\DeviceGroup::class);
    $resource('device-groups/{deviceGroup}', 'device-groups.show', V1\DeviceGroup::class);
    $resource('device-groups/{deviceGroup}/devices', 'device-groups.devices', V1\Device::class);

    $resource('locations', 'locations.index', V1\Location::class);
    $resource('locations/{location}', 'locations.show', V1\Location::class);
    $resource('locations/{location}/devices', 'locations.devices', V1\Device::class);

    $resource('ports', 'ports.index', V1\Port::class);
    $resource('ports/{port}', 'ports.show', V1\Port::class);
    $resource('ports/{port}/device', 'ports.device', V1\Device::class);

    $resource('fdb-entries', 'fdb-entries.index', V1\FdbEntry::class);
    $resource('fdb-entries/{fdbEntry}', 'fdb-entries.show', V1\FdbEntry::class);
    $resource('fdb-entries/{fdbEntry}/device', 'fdb-entries.device', V1\Device::class);
    $resource('fdb-entries/{fdbEntry}/port', 'fdb-entries.port', V1\Port::class);

    $resource('arp-entries', 'arp-entries.index', V1\ArpEntry::class);
    $resource('arp-entries/{arpEntry}', 'arp-entries.show', V1\ArpEntry::class);
    $resource('arp-entries/{arpEntry}/device', 'arp-entries.device', V1\Device::class);
    $resource('arp-entries/{arpEntry}/port', 'arp-entries.port', V1\Port::class);

    $resource('routing/isis-adjacencies', 'isis-adjacencies.index', V1\IsisAdjacency::class);
    $resource('routing/isis-adjacencies/{isisAdjacency}', 'isis-adjacencies.show', V1\IsisAdjacency::class);
    $resource('routing/isis-adjacencies/{isisAdjacency}/device', 'isis-adjacencies.device', V1\Device::class);
    $resource('routing/isis-adjacencies/{isisAdjacency}/port', 'isis-adjacencies.port', V1\Port::class);
});
