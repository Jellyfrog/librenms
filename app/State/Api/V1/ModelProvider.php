<?php

namespace App\State\Api\V1;

use ApiPlatform\Laravel\Eloquent\Extension\FilterQueryExtension;
use ApiPlatform\Laravel\Eloquent\Paginator;
use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\Pagination;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\V1\ModelResource;
use App\Http\Requests\Api\V1\ResourceRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Reads v1 resources from their Eloquent model, see ModelResource.
 *
 * Collections only contain models the user has access to and need the model policy's viewAny,
 * single resources its view. A to-one related resource, such as /ports/{port}/device, also
 * needs view on the parent. Filters and the sort are the operation's parameters.
 *
 * @implements ProviderInterface<object>
 */
class ModelProvider implements ProviderInterface
{
    public function __construct(
        private readonly Pagination $pagination,
        private readonly FilterQueryExtension $filters,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        $request = app(ResourceRequest::class); // validates the JSON:API query parameters
        $resource = $operation->getClass();
        assert(is_a($resource, ModelResource::class, true));
        $this->validateIncludes($request, $resource);

        $mapper = new ModelMapper($request->user());
        $links = $operation instanceof HttpOperation ? $operation->getUriVariables() ?? [] : [];
        $key = null;
        $parent = null;
        foreach ($links as $parameter => $link) {
            if ($link->getFromClass() === $resource) {
                $key = $uriVariables[$parameter] ?? null;
            } else {
                $parent = [$link, $this->parentModel($request, $link, $uriVariables[$parameter] ?? null)];
            }
        }

        if ($operation instanceof CollectionOperationInterface) {
            return $this->collection($operation, $context, $request, $mapper, $resource, $parent);
        }

        if ($parent !== null) {
            return $this->related($request, $mapper, $resource, ...$parent);
        }

        $model = $resource::model()::query()->find($key);
        if ($model === null) {
            return null;
        }
        Gate::forUser($request->user())->authorize('view', $model);

        return $mapper->resource($resource, $model);
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  class-string<ModelResource>  $resource
     * @param  array{0: Link, 1: Model}|null  $parent
     */
    private function collection(Operation $operation, array $context, ResourceRequest $request, ModelMapper $mapper, string $resource, ?array $parent): Paginator
    {
        $modelClass = $resource::model();
        Gate::forUser($request->user())->authorize('viewAny', $modelClass);

        $query = $modelClass::query()->hasAccess($request->user()); // @phpstan-ignore method.notFound (every v1 model has the hasAccess scope)
        if ($parent !== null) {
            // a to-many relationship, such as the ports of a device
            [$link, $model] = $parent;
            $relation = $model->{(string) $link->getFromProperty()}();
            assert($relation instanceof Relation);
            $key = $query->getModel()->getQualifiedKeyName();
            $query->whereIn($key, $relation->getQuery()->select($key));
        }

        $this->validateFilters($request, $operation, $query);
        $query = $this->filters->apply($query, [], $operation, $context);
        $query->orderBy($query->getModel()->getQualifiedKeyName());

        $paginator = $query->paginate(
            perPage: $this->pagination->getLimit($operation, $context),
            page: $this->pagination->getPage($context),
        );
        $paginator->getCollection()->withRelationshipAutoloading();

        return new Paginator($paginator->through(fn (Model $model): object => $mapper->resource($resource, $model)));
    }

    /**
     * The to-one related resource, such as the device of a port. A missing required relationship,
     * such as the device of an orphaned port, is not found, a missing optional one is null data.
     *
     * @param  class-string<ModelResource>  $resource
     */
    private function related(ResourceRequest $request, ModelMapper $mapper, string $resource, Link $link, Model $parent): ModelResource|JsonResponse|null
    {
        $relationship = (string) $link->getFromProperty();
        $related = $parent->getRelationValue($relationship);

        if ($related instanceof Model) {
            Gate::forUser($request->user())->authorize('view', $related);

            return $mapper->resource($resource, $related);
        }

        $parentResource = $link->getFromClass();
        assert(is_a($parentResource, ModelResource::class, true));
        if ($parentResource::relationships()[$relationship] ?? true) {
            return null;
        }

        return new JsonResponse(['data' => null]);
    }

    private function parentModel(ResourceRequest $request, Link $link, mixed $key): Model
    {
        $resource = $link->getFromClass();
        assert(is_a($resource, ModelResource::class, true));
        $parent = $resource::model()::query()->findOrFail($key);
        Gate::forUser($request->user())->authorize('view', $parent);

        return $parent;
    }

    /**
     * @param  class-string<ModelResource>  $resource
     */
    private function validateIncludes(ResourceRequest $request, string $resource): void
    {
        $unsupported = array_diff($request->listParameter('include'), array_keys($resource::relationships()));

        if ($unsupported) {
            throw ResourceRequest::badParameter('include', 'Unsupported include: ' . implode(', ', $unsupported));
        }
    }

    /**
     * @param  Builder<covariant Model>  $query
     */
    private function validateFilters(ResourceRequest $request, Operation $operation, Builder $query): void
    {
        $validator = Validator::make($request->only('filter'), $query->getModel()::filterValidationRules()); // @phpstan-ignore staticMethod.notFound (Filterable)
        if ($validator->fails()) {
            throw new ValidationException($validator)->status(400);
        }

        $supported = array_map(fn (\ApiPlatform\Metadata\Parameter $parameter): ?string => $parameter->getKey(), iterator_to_array($operation->getParameters() ?? []));
        foreach (array_keys((array) $request->input('filter', [])) as $name) {
            if (! in_array("filter[$name]", $supported, true)) {
                throw ResourceRequest::badParameter("filter.$name", "Unsupported filter: $name");
            }
        }
    }
}
