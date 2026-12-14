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
use App\State\Api\V1\Filter\SortFilter;
use App\Models\Device as DeviceModel;
use App\State\Api\V1\ModelMapper;
use App\State\Api\V1\ModelProvider;
use App\State\Api\V1\SparseFieldsetProvider;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

#[ApiResource(
    shortName: 'devices',
    operations: [
        new GetCollection(uriTemplate: '/devices', name: 'api.v1.devices.index'),
        new Get(uriTemplate: '/devices/{device}', name: 'api.v1.devices.show', uriVariables: ['device' => new Link(fromClass: self::class, identifiers: ['id'])]),
        new GetCollection(uriTemplate: '/device-groups/{deviceGroup}/devices', name: 'api.v1.device-groups.devices', uriVariables: ['deviceGroup' => new Link(fromProperty: 'devices', fromClass: DeviceGroup::class)]),
        new GetCollection(uriTemplate: '/locations/{location}/devices', name: 'api.v1.locations.devices', uriVariables: ['location' => new Link(fromProperty: 'devices', fromClass: Location::class)]),
        new Get(uriTemplate: '/ports/{port}/device', name: 'api.v1.ports.device', uriVariables: ['port' => new Link(fromProperty: 'device', fromClass: Port::class)], normalizationContext: self::RELATED_CONTEXT),
        new Get(uriTemplate: '/fdb-entries/{fdbEntry}/device', name: 'api.v1.fdb-entries.device', uriVariables: ['fdbEntry' => new Link(fromProperty: 'device', fromClass: FdbEntry::class)], normalizationContext: self::RELATED_CONTEXT),
        new Get(uriTemplate: '/arp-entries/{arpEntry}/device', name: 'api.v1.arp-entries.device', uriVariables: ['arpEntry' => new Link(fromProperty: 'device', fromClass: ArpEntry::class)], normalizationContext: self::RELATED_CONTEXT),
        new Get(uriTemplate: '/routing/isis-adjacencies/{isisAdjacency}/device', name: 'api.v1.isis-adjacencies.device', uriVariables: ['isisAdjacency' => new Link(fromProperty: 'device', fromClass: IsisAdjacency::class)], normalizationContext: self::RELATED_CONTEXT),
    ],
    normalizationContext: ['skip_null_values' => false],
    provider: ModelProvider::class,
    parameters: [
        'fields' => new QueryParameter(provider: SparseFieldsetProvider::class),
        'filter[id]' => new QueryParameter(filter: new FilterableFilter('device_id')),
        'filter[search]' => new QueryParameter(filter: new FilterableFilter('search')),
        'filter[location]' => new QueryParameter(filter: new FilterableFilter('location_id')),
        'filter[displayName]' => new QueryParameter(filter: new FilterableFilter('display')),
        'filter[hostname]' => new QueryParameter(filter: new FilterableFilter('hostname')),
        'filter[systemName]' => new QueryParameter(filter: new FilterableFilter('sysName')),
        'filter[isUp]' => new QueryParameter(filter: new BooleanFilter('status')),
        'filter[deviceType]' => new QueryParameter(filter: new FilterableFilter('type')),
        'filter[os]' => new QueryParameter(filter: new FilterableFilter('os')),
        'filter[osVersion]' => new QueryParameter(filter: new FilterableFilter('version')),
        'filter[osFeatures]' => new QueryParameter(filter: new FilterableFilter('features')),
        'filter[hardware]' => new QueryParameter(filter: new FilterableFilter('hardware')),
        'filter[isMonitored]' => new QueryParameter(filter: new BooleanFilter('disabled', inverted: true)),
        'filter[isIgnored]' => new QueryParameter(filter: new BooleanFilter('ignore')),
        'filter[isAlertingEnabled]' => new QueryParameter(filter: new BooleanFilter('disable_notify', inverted: true)),
        'sort' => new QueryParameter(filter: new SortFilter([
            'displayName' => 'display',
            'hostname' => 'hostname',
            'systemName' => 'sysName',
            'uptime' => 'uptime',
            'deviceType' => 'type',
            'os' => 'os',
            'lastPolledAt' => 'last_polled',
            'createdAt' => 'inserted',
        ])),
    ],
)]
final class Device implements ModelResource
{
    /**
     * Related resource endpoints, such as /ports/{port}/device, link to the resource itself.
     */
    private const array RELATED_CONTEXT = ['skip_null_values' => false, 'item_uri_template' => 'api.v1.devices.show'];

    #[ApiProperty(readable: false, identifier: true)]
    public int $id;
    /** Name shown in the web UI. */
    public ?string $displayName = null;
    /** Hostname or IP used to reach the device. */
    public string $hostname;
    /** Resolved IPv4 or IPv6 address. */
    public ?string $ipAddress = null;
    /** Description entered in LibreNMS. */
    public ?string $description = null;
    /** Notes entered in LibreNMS. */
    public ?string $notes = null;
    /** SNMP system name. */
    public ?string $systemName = null;
    /** SNMP system description. */
    public ?string $systemDescription = null;
    /** SNMP system contact. */
    public ?string $systemContact = null;
    /** SNMP object identifier of the device model. */
    public ?string $sysObjectID = null;
    public bool $isUp;
    /** Reason the device is down. */
    public string $statusReason;
    /** Uptime in seconds. */
    public ?int $uptime = null;
    public string $deviceType;
    public ?string $os = null;
    public ?string $osVersion = null;
    public ?string $osFeatures = null;
    public ?string $hardware = null;
    public ?string $serialNumber = null;
    /** Local BGP autonomous system number. */
    public ?int $bgpLocalAs = null;
    /** Whether the device is enabled for monitoring. */
    public bool $isMonitored;
    public bool $isIgnored;
    public bool $isStatusIgnored;
    public bool $isAlertingEnabled;
    public ?DateTimeInterface $lastPolledAt = null;
    /** Duration in seconds. */
    public ?float $lastPollDuration = null;
    public ?DateTimeInterface $lastDiscoveredAt = null;
    /** Duration in seconds. */
    public ?float $lastDiscoveryDuration = null;
    public ?DateTimeInterface $createdAt = null;
    /** Null when the device has no location, or the user may not view it. */
    public ?Location $location = null;

    public static function model(): string
    {
        return DeviceModel::class;
    }

    public static function fromModel(Model $model, ModelMapper $mapper): static
    {
        assert($model instanceof DeviceModel);
        $device = new self;
        $device->id = $model->device_id;
        $device->displayName = $model->display;
        $device->hostname = $model->hostname;
        $device->ipAddress = $model->ip;
        $device->description = $model->purpose;
        $device->notes = $model->notes;
        $device->systemName = $model->sysName;
        $device->systemDescription = $model->sysDescr;
        $device->systemContact = $model->sysContact;
        $device->sysObjectID = $model->sysObjectID;
        $device->isUp = (bool) $model->status;
        $device->statusReason = (string) $model->status_reason;
        $device->uptime = $model->uptime;
        $device->deviceType = (string) $model->type;
        $device->os = $model->os;
        $device->osVersion = $model->version;
        $device->osFeatures = $model->features;
        $device->hardware = $model->hardware;
        $device->serialNumber = $model->serial;
        $device->bgpLocalAs = $model->bgpLocalAs;
        $device->isMonitored = ! $model->disabled;
        $device->isIgnored = (bool) $model->ignore;
        $device->isStatusIgnored = (bool) $model->ignore_status;
        $device->isAlertingEnabled = ! $model->disable_notify;
        $device->lastPolledAt = $model->last_polled;
        $device->lastPollDuration = $model->last_polled_timetaken;
        $device->lastDiscoveredAt = $model->last_discovered;
        $device->lastDiscoveryDuration = $model->last_discovered_timetaken;
        $device->createdAt = $model->inserted;
        $device->location = $mapper->related($model->location, Location::class);

        return $device;
    }

    public static function relationships(): array
    {
        return ['location' => false];
    }
}
