<?php

namespace LibreNMS\Tests\Feature\Http;

use App\Models\Device;
use App\Models\Sensor;
use App\Models\User;
use App\Models\WirelessSensor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LibreNMS\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;

/**
 * Pages moved from bootgrid to x-data-table render the component and their endpoint answers paginator requests.
 */
final class DataTablePagesTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return [
            'devices' => ['/devices', '/ajax/table/device', [], 'table.device.export'],
            'storage' => ['/health/storage', '/ajax/table/storages', ['view' => 'detail', 'status' => ''], 'table.storages.export'],
            'processor' => ['/health/processor', '/ajax/table/processors', ['view' => 'detail', 'status' => ''], 'table.processors.export'],
            'mempool' => ['/health/mempool', '/ajax/table/mempools', ['view' => 'detail', 'status' => ''], 'table.mempools.export'],
            'diskio' => ['/health/diskio', '/ajax/table/diskio', ['view' => 'detail']],
            'printer-supply' => ['/health/printer-supply', '/ajax/table/printer-supply', ['view' => 'detail']],
            'sensors' => ['/health/temperature', '/ajax/table/sensors', ['view' => 'detail', 'class' => 'temperature', 'status' => ''], 'table.sensors.export'],
            'wireless' => ['/wireless/clients', '/ajax/table/wireless', ['view' => 'detail', 'class' => 'clients']],
        ];
    }

    #[DataProvider('pages')]
    public function testPageUsesDataTable(string $page, string $endpoint, array $params, ?string $export = null): void
    {
        Role::findOrCreate('admin');
        $admin = User::factory()->create(['enabled' => 1])->assignRole('admin');
        // the health and wireless pages only list sensor classes that exist
        $device = Device::factory()->create();
        Sensor::factory()->for($device)->create(['sensor_class' => 'temperature']);
        WirelessSensor::factory()->for($device)->create(['sensor_class' => 'clients']);

        $response = $this->actingAs($admin)->get($page)
            ->assertOk()
            ->assertSee('dataTable(', false)
            ->assertDontSee('bootgrid(', false);

        // pages with a CSV export button
        if ($export) {
            $response->assertSee(str_replace('/', '\\\\\\/', route($export)), false);
            $this->actingAs($admin)->get(route($export, [...$params, 'page' => 1, 'per_page' => 10, 'sort' => ['device_hostname' => 'asc']]))->assertOk();
        }

        $this->actingAs($admin)->postJson($endpoint, [...$params, 'page' => 1, 'per_page' => 50])
            ->assertOk()
            ->assertJsonStructure(['data', 'current_page', 'last_page', 'per_page', 'total']);
    }
}
