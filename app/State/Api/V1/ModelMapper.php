<?php

namespace App\State\Api\V1;

use App\ApiResource\V1\ModelResource;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Maps models to v1 resources for a user. A related model the user may not view is
 * null, so a relationship never reveals more than its own endpoint would.
 */
final readonly class ModelMapper
{
    public function __construct(private ?Authenticatable $user)
    {
    }

    /**
     * @param  class-string  $resource  a ModelResource
     */
    public function resource(string $resource, Model $model): object
    {
        assert(is_a($resource, ModelResource::class, true));

        return $resource::fromModel($model, $this);
    }

    /**
     * @template TResource of ModelResource
     *
     * @param  class-string<TResource>  $resource
     * @return TResource|null null when there is no related model or the user may not view it
     */
    public function related(?Model $model, string $resource): ?ModelResource
    {
        if ($model === null || ! $this->user instanceof User || ! $this->user->can('view', $model)) {
            return null;
        }

        return $resource::fromModel($model, $this);
    }
}
