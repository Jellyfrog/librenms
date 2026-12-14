<?php

namespace App\ApiResource\V1;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\QueryParameter;
use App\State\Api\V1\Filter\BooleanFilter;
use App\State\Api\V1\Filter\FilterableFilter;
use App\State\Api\V1\Filter\MacAddressFilter;
use App\State\Api\V1\Filter\SortFilter;
use App\Models\Port as PortModel;
use App\State\Api\V1\ModelMapper;
use App\State\Api\V1\ModelProvider;
use App\State\Api\V1\SparseFieldsetProvider;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

#[ApiResource(
    shortName: 'ports',
    operations: [
        new GetCollection(uriTemplate: '/ports', name: 'api.v1.ports.index'),
        new GetCollection(uriTemplate: '/devices/{device}/ports', name: 'api.v1.devices.ports', uriVariables: ['device' => new Link(fromProperty: 'ports', fromClass: Device::class)]),
        new Get(uriTemplate: '/ports/{port}', name: 'api.v1.ports.show', uriVariables: ['port' => new Link(fromClass: self::class, identifiers: ['id'])]),
        new Get(uriTemplate: '/fdb-entries/{fdbEntry}/port', name: 'api.v1.fdb-entries.port', uriVariables: ['fdbEntry' => new Link(fromProperty: 'port', fromClass: FdbEntry::class)], normalizationContext: self::RELATED_CONTEXT),
        new Get(uriTemplate: '/arp-entries/{arpEntry}/port', name: 'api.v1.arp-entries.port', uriVariables: ['arpEntry' => new Link(fromProperty: 'port', fromClass: ArpEntry::class)], normalizationContext: self::RELATED_CONTEXT),
        new Get(uriTemplate: '/routing/isis-adjacencies/{isisAdjacency}/port', name: 'api.v1.isis-adjacencies.port', uriVariables: ['isisAdjacency' => new Link(fromProperty: 'port', fromClass: IsisAdjacency::class)], normalizationContext: self::RELATED_CONTEXT),
    ],
    normalizationContext: ['skip_null_values' => false],
    provider: ModelProvider::class,
    parameters: [
        'fields' => new QueryParameter(provider: SparseFieldsetProvider::class),
        'filter[id]' => new QueryParameter(filter: new FilterableFilter('port_id')),
        'filter[search]' => new QueryParameter(filter: new FilterableFilter('search')),
        'filter[device]' => new QueryParameter(filter: new FilterableFilter('device_id')),
        'filter[name]' => new QueryParameter(filter: new FilterableFilter('ifName')),
        'filter[description]' => new QueryParameter(filter: new FilterableFilter('ifAlias')),
        'filter[ifIndex]' => new QueryParameter(filter: new FilterableFilter('ifIndex')),
        'filter[ifDescr]' => new QueryParameter(filter: new FilterableFilter('ifDescr')),
        'filter[interfaceType]' => new QueryParameter(filter: new FilterableFilter('ifType')),
        'filter[administrativeStatus]' => new QueryParameter(filter: new FilterableFilter('ifAdminStatus')),
        'filter[operationalStatus]' => new QueryParameter(filter: new FilterableFilter('ifOperStatus')),
        'filter[speed]' => new QueryParameter(filter: new FilterableFilter('ifSpeed')),
        'filter[duplex]' => new QueryParameter(filter: new FilterableFilter('ifDuplex')),
        'filter[mtu]' => new QueryParameter(filter: new FilterableFilter('ifMtu')),
        'filter[macAddress]' => new QueryParameter(filter: new MacAddressFilter('ifPhysAddress')),
        'filter[untaggedVlan]' => new QueryParameter(filter: new FilterableFilter('ifVlan')),
        'filter[isPollingEnabled]' => new QueryParameter(filter: new BooleanFilter('disabled', inverted: true)),
        'filter[isIgnored]' => new QueryParameter(filter: new BooleanFilter('ignore')),
        'filter[isDeleted]' => new QueryParameter(filter: new BooleanFilter('deleted')),
        'sort' => new QueryParameter(filter: new SortFilter([
            'name' => 'ifName',
            'description' => 'ifAlias',
            'ifIndex' => 'ifIndex',
            'ifDescr' => 'ifDescr',
            'interfaceType' => 'ifType',
            'administrativeStatus' => 'ifAdminStatus',
            'operationalStatus' => 'ifOperStatus',
            'speed' => 'ifSpeed',
        ])),
    ],
)]
final class Port implements ModelResource
{
    /**
     * Related resource endpoints, such as /fdb-entries/{fdbEntry}/port, link to the resource itself.
     */
    private const array RELATED_CONTEXT = ['skip_null_values' => false, 'item_uri_template' => 'api.v1.ports.show'];

    #[ApiProperty(readable: false, identifier: true)]
    public int $id;
    /** Name shown in the web UI. */
    public string $displayName;
    /** Interface name. */
    public ?string $name = null;
    /** Interface alias configured on the device. */
    public ?string $description = null;
    /** SNMP interface index. */
    public ?int $ifIndex = null;
    /** Interface description reported by the device. */
    public ?string $ifDescr = null;
    /** IANA interface type. */
    public ?string $interfaceType = null;
    public ?string $administrativeStatus = null;
    public ?string $operationalStatus = null;
    /** Speed in bits per second. */
    public ?int $speed = null;
    public ?string $duplex = null;
    /** MTU in bytes. */
    public ?int $mtu = null;
    public ?string $macAddress = null;
    /** Untagged VLAN such as the access VLAN or PVID. */
    public ?string $untaggedVlan = null;
    /** Trunk encapsulation such as dot1Q. */
    public ?string $trunkEncapsulation = null;
    /** Whether polling is enabled for the port. */
    public bool $isPollingEnabled;
    public bool $isIgnored;
    public bool $isDeleted;
    public ?DateTimeInterface $lastPolledAt = null;
    /** Null when the user may not view the device. */
    public ?Device $device = null;

    public static function model(): string
    {
        return PortModel::class;
    }

    public static function fromModel(Model $model, ModelMapper $mapper): static
    {
        assert($model instanceof PortModel);
        $port = new self;
        $port->id = $model->port_id;
        $port->displayName = $model->getLabel();
        $port->name = $model->ifName;
        $port->description = $model->ifAlias;
        $port->ifIndex = $model->ifIndex;
        $port->ifDescr = $model->ifDescr;
        $port->interfaceType = $model->ifType;
        $port->administrativeStatus = $model->ifAdminStatus?->value;
        $port->operationalStatus = $model->ifOperStatus?->value;
        $port->speed = $model->ifSpeed;
        $port->duplex = $model->ifDuplex;
        $port->mtu = $model->ifMtu;
        $port->macAddress = $model->ifPhysAddress;
        $port->untaggedVlan = $model->ifVlan;
        $port->trunkEncapsulation = $model->ifTrunk;
        $port->isPollingEnabled = ! $model->disabled;
        $port->isIgnored = (bool) $model->ignore;
        $port->isDeleted = (bool) $model->deleted;
        $port->lastPolledAt = $model->poll_time ? Carbon::createFromTimestampUTC($model->poll_time) : null;
        $port->device = $mapper->related($model->device, Device::class);

        return $port;
    }

    public static function relationships(): array
    {
        return ['device' => true];
    }
}
