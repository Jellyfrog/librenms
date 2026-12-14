<?php

namespace App\State\Api\V1;

use ApiPlatform\JsonApi\Filter\SparseFieldsetParameterProvider;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;
use ApiPlatform\Metadata\Property\Factory\PropertyMetadataFactoryInterface;
use ApiPlatform\Metadata\Property\Factory\PropertyNameCollectionFactoryInterface;
use ApiPlatform\State\ParameterProviderInterface;

/**
 * The JSON:API fields[TYPE] parameter.
 *
 * API Platform's sparse fieldset selects the fields of the whole document, so a fieldset for
 * only an included type would leave the primary resources without any fields. A type without
 * a fieldset keeps all its fields. Fieldsets that are not a string per type are ignored,
 * ResourceRequest has already rejected the invalid ones.
 */
final readonly class SparseFieldsetProvider implements ParameterProviderInterface
{
    public function __construct(
        private SparseFieldsetParameterProvider $fieldsets,
        private PropertyNameCollectionFactoryInterface $propertyNames,
        private PropertyMetadataFactoryInterface $properties,
    ) {
    }

    public function provide(Parameter $parameter, array $parameters = [], array $context = []): ?Operation
    {
        $operation = $context['operation'] ?? null;
        $value = $parameter->getValue();
        if (! $operation instanceof Operation || ! is_array($value)) {
            return null;
        }

        $fieldsets = array_filter($value, fn (mixed $fields, int|string $type): bool => is_string($type) && is_string($fields), ARRAY_FILTER_USE_BOTH);
        $type = (string) $operation->getShortName();
        if (! in_array(strtolower($type), array_map(strtolower(...), array_keys($fieldsets)), true)) {
            $fieldsets[$type] = implode(',', $this->readableProperties((string) $operation->getClass()));
        }

        return $this->fieldsets->provide($parameter->withValue($fieldsets), $parameters, $context);
    }

    /**
     * @return list<string>
     */
    private function readableProperties(string $class): array
    {
        $readable = [];
        foreach ($this->propertyNames->create($class) as $property) {
            if ($this->properties->create($class, $property)->isReadable()) {
                $readable[] = $property;
            }
        }

        return $readable;
    }
}
