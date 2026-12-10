<?php

namespace App\State\Api\V1\Filter;

use ApiPlatform\Metadata\FilterInterface as MetadataFilterInterface;
use ApiPlatform\Metadata\Laravel\SkipAutoconfigure;
use ApiPlatform\Laravel\Eloquent\Filter\FilterInterface;
use ApiPlatform\Metadata\Parameter;
use Illuminate\Database\Eloquent\Builder;
use App\Http\Requests\Api\V1\ResourceRequest;
use Illuminate\Support\Str;

/**
 * The JSON:API sort parameter: a comma separated list of sort names, - for descending.
 */
#[SkipAutoconfigure]
class SortFilter implements FilterInterface, MetadataFilterInterface
{
    /**
     * @param  array<string, string>  $sorts  sort name => column
     */
    public function __construct(private readonly array $sorts)
    {
    }

    public function apply(Builder $builder, mixed $values, Parameter $parameter, array $context = []): Builder
    {
        foreach (array_filter(explode(',', is_string($values) ? Str::trim($values) : '')) as $sort) {
            $descending = str_starts_with($sort, '-');
            $name = $descending ? substr($sort, 1) : $sort;
            $column = $this->sorts[$name] ?? throw ResourceRequest::badParameter('sort', "Unsupported sort: $name");

            $builder->orderBy($builder->qualifyColumn($column), $descending ? 'desc' : 'asc');
        }

        return $builder;
    }

    /**
     * Not used, the specification is resources/openapi/v1.yaml.
     *
     * @return array{}
     */
    public function getDescription(string $resourceClass): array
    {
        return [];
    }
}
