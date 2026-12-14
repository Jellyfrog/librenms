<?php

namespace App\ApiResource\V1;

use App\State\Api\V1\ModelMapper;
use Illuminate\Database\Eloquent\Model;

/**
 * A v1 resource read from an Eloquent model by the ModelProvider. Its public properties
 * are the attributes, in output order, and its to-one relationships, which are other
 * resources.
 */
interface ModelResource
{
    /**
     * @return class-string<Model>
     */
    public static function model(): string;

    public static function fromModel(Model $model, ModelMapper $mapper): static;

    /**
     * The to-one relationships, which may be included. A required relationship is one every
     * record has, so a missing one is a broken record and its related resource is not found.
     * An optional one that is missing is null data.
     *
     * @return array<string, bool> relationship name => required
     */
    public static function relationships(): array;
}
