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
use App\Models\PortsFdb;
use App\State\Api\V1\ModelMapper;
use App\State\Api\V1\ModelProvider;
use App\State\Api\V1\SparseFieldsetProvider;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

#[ApiResource(
    shortName: 'fdb-entries',
    operations: [
        new GetCollection(uriTemplate: '/fdb-entries', name: 'api.v1.fdb-entries.index'),
        new Get(uriTemplate: '/fdb-entries/{fdbEntry}', name: 'api.v1.fdb-entries.show', uriVariables: ['fdbEntry' => new Link(fromClass: self::class, identifiers: ['id'])]),
    ],
    normalizationContext: ['skip_null_values' => false],
    provider: ModelProvider::class,
    parameters: [
        'fields' => new QueryParameter(provider: SparseFieldsetProvider::class),
        'filter[id]' => new QueryParameter(filter: new FilterableFilter('ports_fdb_id')),
        'filter[search]' => new QueryParameter(filter: new FilterableFilter('search')),
        'filter[device]' => new QueryParameter(filter: new FilterableFilter('device_id')),
        'filter[port]' => new QueryParameter(filter: new FilterableFilter('port_id')),
        'filter[macAddress]' => new QueryParameter(filter: new MacAddressFilter('mac_address')),
        'filter[vlan]' => new QueryParameter(filter: new FilterableFilter('vlan')),
        'sort' => new QueryParameter(filter: new SortFilter([
            'macAddress' => 'mac_address',
            'vlan' => 'vlan',
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ])),
    ],
)]
final class FdbEntry implements ModelResource
{
    #[ApiProperty(readable: false, identifier: true)]
    public int $id;
    /** MAC address as 12 hex digits without separators, such as 000a1fa3cc14. */
    public string $macAddress;
    /** VLAN ID the address was learned in. Null when the device does not report one. */
    public ?int $vlan = null;
    /** When the address was first seen. */
    public ?DateTimeInterface $createdAt = null;
    /** When the address was last seen. */
    public ?DateTimeInterface $updatedAt = null;
    /** Null when the user may not view the device. */
    public ?Device $device = null;
    /** Null when the entry was learned on an unknown port, or the user may not view the port. */
    public ?Port $port = null;

    public static function model(): string
    {
        return PortsFdb::class;
    }

    public static function fromModel(Model $model, ModelMapper $mapper): static
    {
        assert($model instanceof PortsFdb);
        $entry = new self;
        $entry->id = $model->ports_fdb_id;
        $entry->macAddress = $model->mac_address;
        $entry->vlan = $model->vlan;
        $entry->createdAt = $model->created_at;
        $entry->updatedAt = $model->updated_at;
        $entry->device = $mapper->related($model->device, Device::class);
        $entry->port = $mapper->related($model->port, Port::class);

        return $entry;
    }

    public static function relationships(): array
    {
        return ['device' => true, 'port' => false];
    }
}
