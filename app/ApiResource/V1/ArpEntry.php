<?php

namespace App\ApiResource\V1;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\QueryParameter;
use App\State\Api\V1\Filter\FilterableFilter;
use App\State\Api\V1\Filter\MacAddressFilter;
use App\State\Api\V1\Filter\SortFilter;
use App\Models\Ipv4Mac;
use App\State\Api\V1\ModelMapper;
use App\State\Api\V1\ModelProvider;
use App\State\Api\V1\SparseFieldsetProvider;
use Illuminate\Database\Eloquent\Model;

#[ApiResource(
    shortName: 'arp-entries',
    operations: [
        new GetCollection(uriTemplate: '/arp-entries', name: 'api.v1.arp-entries.index'),
        new Get(uriTemplate: '/arp-entries/{arpEntry}', name: 'api.v1.arp-entries.show', uriVariables: ['arpEntry' => new Link(fromClass: self::class, identifiers: ['id'])]),
    ],
    normalizationContext: ['skip_null_values' => false],
    provider: ModelProvider::class,
    parameters: [
        'fields' => new QueryParameter(provider: SparseFieldsetProvider::class),
        'filter[id]' => new QueryParameter(filter: new FilterableFilter('id')),
        'filter[search]' => new QueryParameter(filter: new FilterableFilter('search')),
        'filter[device]' => new QueryParameter(filter: new FilterableFilter('device_id')),
        'filter[port]' => new QueryParameter(filter: new FilterableFilter('port_id')),
        'filter[ipAddress]' => new QueryParameter(filter: new FilterableFilter('ipv4_address')),
        'filter[macAddress]' => new QueryParameter(filter: new MacAddressFilter('mac_address')),
        'filter[vrfName]' => new QueryParameter(filter: new FilterableFilter('context_name')),
        'sort' => new QueryParameter(filter: new SortFilter([
            'ipAddress' => 'ipv4_address',
            'macAddress' => 'mac_address',
            'vrfName' => 'context_name',
        ])),
    ],
)]
final class ArpEntry implements ModelResource
{
    #[ApiProperty(readable: false, identifier: true)]
    public int $id;
    /** IPv4 address. */
    public string $ipAddress;
    /** MAC address as 12 hex digits without separators, such as 000a1fa3cc14. */
    public string $macAddress;
    /** VRF the entry belongs to, as the name of the SNMP context it was read from. Null or empty for the default VRF. */
    public ?string $vrfName = null;
    /** Null when the user may not view the device. */
    public ?Device $device = null;
    /** Null when the entry was learned on an unknown port, or the user may not view the port. */
    public ?Port $port = null;

    public static function model(): string
    {
        return Ipv4Mac::class;
    }

    public static function fromModel(Model $model, ModelMapper $mapper): static
    {
        assert($model instanceof Ipv4Mac);
        $entry = new self;
        $entry->id = $model->id;
        $entry->ipAddress = $model->ipv4_address;
        $entry->macAddress = $model->mac_address;
        $entry->vrfName = $model->context_name;
        $entry->device = $mapper->related($model->device, Device::class);
        $entry->port = $mapper->related($model->port, Port::class);

        return $entry;
    }

    public static function relationships(): array
    {
        return ['device' => true, 'port' => false];
    }
}
