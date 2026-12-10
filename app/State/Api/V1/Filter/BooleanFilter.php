<?php

namespace App\State\Api\V1\Filter;

use ApiPlatform\Metadata\Laravel\SkipAutoconfigure;

/**
 * A true or false filter on a column storing 1 or 0, which may be the opposite
 * of the attribute, such as disabled for isMonitored.
 */
#[SkipAutoconfigure]
class BooleanFilter extends FilterableFilter
{
    public function __construct(string $column, private readonly bool $inverted = false)
    {
        parent::__construct($column);
    }

    /**
     * Only equality and set operators, an ordering of true and false has no meaning.
     */
    protected function value(mixed $value, string $operator, string $parameter): mixed
    {
        if (! in_array($operator, ['eq', 'neq', 'in', 'not_in'], true)) {
            $this->invalid($operator, $parameter);
        }

        return $this->convert($value, $operator, $parameter, function (mixed $value): ?int {
            $bool = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

            return $bool === null ? null : (int) ($bool !== $this->inverted);
        });
    }
}
