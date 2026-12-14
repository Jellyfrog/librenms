<?php

namespace App\ApiResource\V1;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\QueryParameter;
use App\Models\DeviceGroup as DeviceGroupModel;
use App\State\Api\V1\Filter\FilterableFilter;
use App\State\Api\V1\Filter\SortFilter;
use App\State\Api\V1\ModelMapper;
use App\State\Api\V1\ModelProvider;
use App\State\Api\V1\SparseFieldsetProvider;
use Illuminate\Database\Eloquent\Model;

#[ApiResource(
    shortName: 'device-groups',
    operations: [
        new GetCollection(uriTemplate: '/device-groups', name: 'api.v1.device-groups.index'),
        new GetCollection(uriTemplate: '/devices/{device}/groups', name: 'api.v1.devices.groups', uriVariables: ['device' => new Link(fromProperty: 'groups', fromClass: Device::class)]),
        new Get(uriTemplate: '/device-groups/{deviceGroup}', name: 'api.v1.device-groups.show', uriVariables: ['deviceGroup' => new Link(fromClass: self::class, identifiers: ['id'])]),
    ],
    normalizationContext: ['skip_null_values' => false],
    provider: ModelProvider::class,
    parameters: [
        'fields' => new QueryParameter(provider: SparseFieldsetProvider::class),
        'filter[id]' => new QueryParameter(filter: new FilterableFilter('id')),
        'filter[search]' => new QueryParameter(filter: new FilterableFilter('search')),
        'filter[name]' => new QueryParameter(filter: new FilterableFilter('name')),
        'filter[groupType]' => new QueryParameter(filter: new FilterableFilter('type')),
        'sort' => new QueryParameter(filter: new SortFilter([
            'name' => 'name',
            'groupType' => 'type',
        ])),
    ],
)]
final class DeviceGroup implements ModelResource
{
    #[ApiProperty(readable: false, identifier: true)]
    public int $id;
    public string $name;
    public ?string $description = null;
    /** Static groups list their devices, dynamic groups match devices by rules. */
    public string $groupType;

    public static function model(): string
    {
        return DeviceGroupModel::class;
    }

    public static function fromModel(Model $model, ModelMapper $mapper): static
    {
        assert($model instanceof DeviceGroupModel);
        $group = new self;
        $group->id = $model->id;
        $group->name = $model->name;
        $group->description = $model->desc;
        $group->groupType = (string) $model->type;

        return $group;
    }

    public static function relationships(): array
    {
        return [];
    }
}
