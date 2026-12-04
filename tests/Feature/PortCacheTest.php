<?php

namespace LibreNMS\Tests\Feature;

use App\Models\Device;
use App\Models\Ipv4Address;
use App\Models\Ipv6Address;
use App\Models\Port;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use LibreNMS\Cache\Port as PortCache;
use LibreNMS\Tests\DBTestCase;

final class PortCacheTest extends DBTestCase
{
    use DatabaseTransactions;

    public function testNameLookupsDoNotShareTheirCache(): void
    {
        $device = Device::factory()->create();
        $port = Port::factory()->for($device)->create(['ifIndex' => 7, 'ifName' => 'eth7']);

        $cache = new PortCache;
        $this->assertSame('eth7', $cache->getNameFromIfIndex(7, $device));
        $this->assertSame($port->port_id, $cache->getIdFromIfName('eth7', $device));

        $cache = new PortCache;
        $this->assertSame($port->port_id, $cache->getIdFromIfName('eth7', $device));
        $this->assertSame('eth7', $cache->getNameFromIfIndex(7, $device));
    }

    public function testPortsSharingAnIfNameKeepTheirNames(): void
    {
        $device = Device::factory()->create();
        Port::factory()->for($device)->create(['ifIndex' => 1, 'ifName' => 'Gi0/1', 'deleted' => 1]);
        $current = Port::factory()->for($device)->create(['ifIndex' => 2, 'ifName' => 'Gi0/1']);

        $cache = new PortCache;
        $this->assertSame('Gi0/1', $cache->getNameFromIfIndex(1, $device));
        $this->assertSame('Gi0/1', $cache->getNameFromIfIndex(2, $device));
        $this->assertSame($current->port_id, $cache->getIdFromIfName('Gi0/1', $device));
    }

    public function testIndexAndNameLookupsShareOneQuery(): void
    {
        $device = Device::factory()->create();
        $port = Port::factory()->for($device)->create(['ifIndex' => 3, 'ifName' => 'eth3']);

        $cache = new PortCache;
        DB::enableQueryLog();
        $this->assertSame($port->port_id, $cache->getIdFromIfIndex('3', $device));
        $this->assertSame($port->port_id, $cache->getIdFromIfName('eth3', $device->device_id));
        $this->assertSame('eth3', $cache->getNameFromIfIndex(3, $device));
        $this->assertNull($cache->getIdFromIfIndex(4, $device));
        $this->assertNull($cache->getNameFromIfIndex(4, $device));

        $this->assertCount(1, DB::getQueryLog());
        DB::disableQueryLog();
    }

    public function testIpLookupIsCached(): void
    {
        $device = Device::factory()->create();
        $port = Port::factory()->for($device)->create();
        Ipv4Address::factory()->create(['port_id' => $port->port_id, 'ipv4_address' => '192.0.2.1', 'context_name' => '']);

        $cache = new PortCache;
        $this->assertSame($port->port_id, $cache->getIdFromIp('192.0.2.1', null, $device));

        DB::enableQueryLog();
        $this->assertSame($port->port_id, $cache->getIdFromIp('192.0.2.1', null, $device));
        $this->assertSame($port->port_id, $cache->getIdFromIp('192.0.2.1', '', $device->device_id));
        $this->assertCount(0, DB::getQueryLog());
        DB::disableQueryLog();
    }

    public function testIpLookupCachesMisses(): void
    {
        $device = Device::factory()->create();

        $cache = new PortCache;
        $this->assertNull($cache->getIdFromIp('192.0.2.2', null, $device));

        DB::enableQueryLog();
        $this->assertNull($cache->getIdFromIp('192.0.2.2', null, $device));
        $this->assertCount(0, DB::getQueryLog());
        DB::disableQueryLog();
    }

    public function testIpLookupHandlesIpv6(): void
    {
        $device = Device::factory()->create();
        $port = Port::factory()->for($device)->create();
        Ipv6Address::factory()->create([
            'port_id' => $port->port_id,
            'ipv6_address' => '2001:0db8:0000:0000:0000:0000:0000:0001',
            'ipv6_compressed' => '2001:db8::1',
            'context_name' => '',
        ]);

        $cache = new PortCache;
        $this->assertSame($port->port_id, $cache->getIdFromIp('2001:db8::1', null, $device));

        DB::enableQueryLog();
        $this->assertSame($port->port_id, $cache->getIdFromIp('2001:db8::1', null, $device));
        $this->assertCount(0, DB::getQueryLog());
        DB::disableQueryLog();
    }

    public function testIpLookupCachesPerContext(): void
    {
        $device = Device::factory()->create();
        $default = Port::factory()->for($device)->create();
        $vrf = Port::factory()->for($device)->create();
        Ipv4Address::factory()->create(['port_id' => $default->port_id, 'ipv4_address' => '192.0.2.3', 'context_name' => '']);
        Ipv4Address::factory()->create(['port_id' => $vrf->port_id, 'ipv4_address' => '192.0.2.3', 'context_name' => 'vrf-a']);

        $cache = new PortCache;
        $this->assertSame($default->port_id, $cache->getIdFromIp('192.0.2.3', null, $device));
        $this->assertSame($vrf->port_id, $cache->getIdFromIp('192.0.2.3', 'vrf-a', $device));
        $this->assertNull($cache->getIdFromIp('192.0.2.3', 'vrf-b', $device));
        $this->assertSame($default->port_id, $cache->getIdFromIp('192.0.2.3', null, $device));
    }

    public function testDeviceAndAllDeviceIpLookupsDoNotShareTheirCache(): void
    {
        $device = Device::factory()->create();
        $other = Device::factory()->create();
        $port = Port::factory()->for($other)->create();
        Ipv4Address::factory()->create(['port_id' => $port->port_id, 'ipv4_address' => '192.0.2.4', 'context_name' => '']);

        // scoped lookup first, then searching all devices must still find the other device's port
        $cache = new PortCache;
        $this->assertNull($cache->getIdFromIp('192.0.2.4', null, $device));
        $this->assertSame($port->port_id, $cache->getIdFromIp('192.0.2.4'));

        // and the reverse order must not leak the other device's port into the scoped lookup
        $cache = new PortCache;
        $this->assertSame($port->port_id, $cache->getIdFromIp('192.0.2.4'));
        $this->assertNull($cache->getIdFromIp('192.0.2.4', null, $device));
    }
}
