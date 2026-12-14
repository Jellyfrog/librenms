<?php

namespace App\State\Api\V1\Filter;

use ApiPlatform\Metadata\FilterInterface as MetadataFilterInterface;
use ApiPlatform\Metadata\Laravel\SkipAutoconfigure;
use ApiPlatform\Laravel\Eloquent\Filter\FilterInterface;
use ApiPlatform\Metadata\Parameter;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use App\Http\Requests\Api\V1\ResourceRequest;
use Illuminate\Validation\ValidationException;

/**
 * A filter[name] parameter using the model's Filterable operators:
 * filter[name][operator]=value, filter[name]=value is short for the eq operator, contains for search.
 * Only the null value of eq, neq, is_empty and is_not_empty is valid.
 */
#[SkipAutoconfigure]
class FilterableFilter implements FilterInterface, MetadataFilterInterface
{
    /**
     * @param  string  $column  the Filterable field
     */
    public function __construct(protected readonly string $column)
    {
    }

    public function apply(Builder $builder, mixed $values, Parameter $parameter, array $context = []): Builder
    {
        $key = (string) $parameter->getKey();
        $name = (string) preg_replace('/^filter\[(.*)]$/', '$1', $key);

        foreach (ResourceRequest::filterOperators($name, $values) as $operator => $value) {
            $operator = (string) $operator;
            $value = ResourceRequest::clean($value);
            if ($value === null && ! in_array($operator, ['eq', 'neq', 'is_empty', 'is_not_empty'], true)) {
                $this->invalid($operator, $key);
            }

            $builder->applyFilter($this->column, $operator, $this->value($value, $operator, $key)); // @phpstan-ignore method.notFound (Filterable)
        }

        return $builder;
    }

    /**
     * The Filterable value for filter[name][operator]=value.
     *
     * @throws ValidationException when the value or the operator is not supported
     */
    protected function value(mixed $value, string $operator, string $parameter): mixed
    {
        return $value;
    }

    /**
     * Convert each value of a set operator, or the single value.
     * Converted values are no longer strings, so set operator lists are split first.
     *
     * @param  Closure(mixed): mixed  $convert  returns null for an invalid value
     */
    protected function convert(mixed $value, string $operator, string $parameter, Closure $convert): mixed
    {
        if (in_array($operator, ['in', 'not_in'], true) && is_string($value)) {
            $value = explode(',', $value);
        }

        $converted = is_array($value) ? array_map($convert, array_values($value)) : $convert($value);

        if ($converted === null || (is_array($converted) && in_array(null, $converted, true))) {
            $this->invalid($operator, $parameter);
        }

        return $converted;
    }

    protected function invalid(string $operator, string $parameter): never
    {
        $name = preg_replace('/^filter\[(.*)]$/', '$1', $parameter);

        throw ResourceRequest::badParameter("filter.$name", "Invalid $operator filter: $name");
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
