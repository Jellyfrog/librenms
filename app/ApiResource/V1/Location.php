<?php

namespace App\ApiResource\V1;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\QueryParameter;
use App\Models\Location as LocationModel;
use App\State\Api\V1\Filter\BooleanFilter;
use App\State\Api\V1\Filter\FilterableFilter;
use App\State\Api\V1\Filter\SortFilter;
use App\State\Api\V1\ModelMapper;
use App\State\Api\V1\ModelProvider;
use App\State\Api\V1\SparseFieldsetProvider;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

#[ApiResource(
    shortName: 'locations',
    operations: [
        new GetCollection(uriTemplate: '/locations', name: 'api.v1.locations.index'),
        new Get(uriTemplate: '/locations/{location}', name: 'api.v1.locations.show', uriVariables: ['location' => new Link(fromClass: self::class, identifiers: ['id'])]),
        new Get(uriTemplate: '/devices/{device}/location', name: 'api.v1.devices.location', uriVariables: ['device' => new Link(fromProperty: 'location', fromClass: Device::class)], normalizationContext: self::RELATED_CONTEXT),
    ],
    normalizationContext: ['skip_null_values' => false],
    provider: ModelProvider::class,
    parameters: [
        'fields' => new QueryParameter(provider: SparseFieldsetProvider::class),
        'filter[id]' => new QueryParameter(filter: new FilterableFilter('id')),
        'filter[search]' => new QueryParameter(filter: new FilterableFilter('search')),
        'filter[name]' => new QueryParameter(filter: new FilterableFilter('location')),
        'filter[hasFixedCoordinates]' => new QueryParameter(filter: new BooleanFilter('fixed_coordinates')),
        'sort' => new QueryParameter(filter: new SortFilter([
            'name' => 'location',
            'updatedAt' => 'timestamp',
        ])),
    ],
)]
final class Location implements ModelResource
{
    /**
     * Related resource endpoints, such as /devices/{device}/location, link to the resource itself.
     */
    private const array RELATED_CONTEXT = ['skip_null_values' => false, 'item_uri_template' => 'api.v1.locations.show'];

    #[ApiProperty(readable: false, identifier: true)]
    public int $id;
    /** Location as set on the device or entered in LibreNMS. */
    public string $name;
    public ?float $latitude = null;
    public ?float $longitude = null;
    /** Whether the coordinates were entered by hand rather than looked up. */
    public bool $hasFixedCoordinates;
    public ?DateTimeInterface $updatedAt = null;

    public static function model(): string
    {
        return LocationModel::class;
    }

    public static function fromModel(Model $model, ModelMapper $mapper): static
    {
        assert($model instanceof LocationModel);
        $location = new self;
        $location->id = $model->id;
        $location->name = (string) $model->location;
        $location->latitude = $model->lat;
        $location->longitude = $model->lng;
        $location->hasFixedCoordinates = (bool) $model->fixed_coordinates;
        $location->updatedAt = $model->timestamp;

        return $location;
    }

    public static function relationships(): array
    {
        return [];
    }
}
