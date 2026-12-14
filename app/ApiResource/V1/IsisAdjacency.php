<?php

namespace App\ApiResource\V1;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\QueryParameter;
use App\State\Api\V1\Filter\FilterableFilter;
use App\State\Api\V1\Filter\SortFilter;
use App\Models\IsisAdjacency as IsisAdjacencyModel;
use App\State\Api\V1\ModelMapper;
use App\State\Api\V1\ModelProvider;
use App\State\Api\V1\SparseFieldsetProvider;
use Illuminate\Database\Eloquent\Model;

#[ApiResource(
    shortName: 'isis-adjacencies',
    operations: [
        new GetCollection(uriTemplate: '/routing/isis-adjacencies', name: 'api.v1.isis-adjacencies.index'),
        new Get(uriTemplate: '/routing/isis-adjacencies/{isisAdjacency}', name: 'api.v1.isis-adjacencies.show', uriVariables: ['isisAdjacency' => new Link(fromClass: self::class, identifiers: ['id'])]),
    ],
    normalizationContext: ['skip_null_values' => false],
    provider: ModelProvider::class,
    parameters: [
        'fields' => new QueryParameter(provider: SparseFieldsetProvider::class),
        'filter[id]' => new QueryParameter(filter: new FilterableFilter('id')),
        'filter[search]' => new QueryParameter(filter: new FilterableFilter('search')),
        'filter[device]' => new QueryParameter(filter: new FilterableFilter('device_id')),
        'filter[port]' => new QueryParameter(filter: new FilterableFilter('port_id')),
        'filter[ifIndex]' => new QueryParameter(filter: new FilterableFilter('ifIndex')),
        'filter[state]' => new QueryParameter(filter: new FilterableFilter('isisISAdjState')),
        'filter[neighborSystemId]' => new QueryParameter(filter: new FilterableFilter('isisISAdjNeighSysID')),
        'filter[neighborIpAddress]' => new QueryParameter(filter: new FilterableFilter('isisISAdjIPAddrAddress')),
        'sort' => new QueryParameter(filter: new SortFilter([
            'ifIndex' => 'ifIndex',
            'state' => 'isisISAdjState',
            'neighborSystemId' => 'isisISAdjNeighSysID',
            'neighborIpAddress' => 'isisISAdjIPAddrAddress',
        ])),
    ],
)]
final class IsisAdjacency implements ModelResource
{
    #[ApiProperty(readable: false, identifier: true)]
    public int $id;
    /** SNMP interface index of the local port. */
    public ?int $ifIndex = null;
    /** Administrative state of the circuit, such as on or off. */
    public ?string $circuitAdministrativeStatus = null;
    /** Narrow (legacy, 0-63) IS-IS metric of the circuit at Level 1. Null when the level is not configured. */
    public ?int $level1Metric = null;
    /** Wide (extended) IS-IS metric of the circuit at Level 1. Null when the level is not configured. */
    public ?int $level1WideMetric = null;
    /** Narrow (legacy, 0-63) IS-IS metric of the circuit at Level 2. Null when the level is not configured. */
    public ?int $level2Metric = null;
    /** Wide (extended) IS-IS metric of the circuit at Level 2. Null when the level is not configured. */
    public ?int $level2WideMetric = null;
    /** Adjacency state, such as up, down or initializing. */
    public ?string $state = null;
    public ?string $neighborSystemType = null;
    /** Neighbour system ID. */
    public ?string $neighborSystemId = null;
    /** Neighbour priority for the adjacency. */
    public ?int $neighborPriority = null;
    /** Device uptime, in seconds, when the adjacency last came up. Not a wall-clock time. */
    public ?int $lastUpTime = null;
    /** Neighbour area address. */
    public ?string $neighborAreaAddress = null;
    /** Neighbour IP address type, such as ipv4 or ipv6. */
    public ?string $neighborIpAddressType = null;
    /** Neighbour IP address. */
    public ?string $neighborIpAddress = null;
    /** Null when the user may not view the device. */
    public ?Device $device = null;
    /** Null when the local port is unknown, or the user may not view the port. */
    public ?Port $port = null;

    public static function model(): string
    {
        return IsisAdjacencyModel::class;
    }

    public static function fromModel(Model $model, ModelMapper $mapper): static
    {
        assert($model instanceof IsisAdjacencyModel);
        $adjacency = new self;
        $adjacency->id = $model->id;
        $adjacency->ifIndex = $model->ifIndex;
        $adjacency->circuitAdministrativeStatus = $model->isisCircAdminState;
        $adjacency->level1Metric = $model->isisCircLevelMetricL1;
        $adjacency->level1WideMetric = $model->isisCircLevelWideMetricL1;
        $adjacency->level2Metric = $model->isisCircLevelMetricL2;
        $adjacency->level2WideMetric = $model->isisCircLevelWideMetricL2;
        $adjacency->state = $model->isisISAdjState;
        $adjacency->neighborSystemType = $model->isisISAdjNeighSysType;
        $adjacency->neighborSystemId = $model->isisISAdjNeighSysID;
        $adjacency->neighborPriority = is_numeric($model->isisISAdjNeighPriority) ? (int) $model->isisISAdjNeighPriority : null;
        $adjacency->lastUpTime = $model->isisISAdjLastUpTime;
        $adjacency->neighborAreaAddress = $model->isisISAdjAreaAddress;
        $adjacency->neighborIpAddressType = $model->isisISAdjIPAddrType;
        $adjacency->neighborIpAddress = $model->isisISAdjIPAddrAddress;
        $adjacency->device = $mapper->related($model->device, Device::class);
        $adjacency->port = $mapper->related($model->port, Port::class);

        return $adjacency;
    }

    public static function relationships(): array
    {
        return ['device' => true, 'port' => false];
    }
}
