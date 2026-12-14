<?php

namespace App\State\Api\V1\Filter;

use ApiPlatform\Metadata\Laravel\SkipAutoconfigure;
use LibreNMS\Util\Mac;

/**
 * A MAC address stored as 12 hex digits. Values may use any common notation,
 * and partial addresses for the pattern operators.
 */
#[SkipAutoconfigure]
class MacAddressFilter extends FilterableFilter
{
    protected function value(mixed $value, string $operator, string $parameter): mixed
    {
        if (in_array($operator, ['is_empty', 'is_not_empty'], true)) {
            return '';
        }

        if ($value === null) {
            return null;
        }

        return $this->convert($value, $operator, $parameter, function (mixed $value): ?string {
            $mac = Mac::searchHex((string) $value);

            return ctype_xdigit($mac) && strlen($mac) <= 12 ? $mac : null;
        });
    }
}
