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
     * Relationship names that may be included.
     *
     * @return list<string>
     */
    public static function relationships(): array;
}
