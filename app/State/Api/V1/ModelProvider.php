<?php

namespace App\State\Api\V1;

use ApiPlatform\Laravel\Eloquent\Extension\FilterQueryExtension;
use ApiPlatform\Laravel\Eloquent\Paginator;
use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use ApiPlatform\State\Pagination\Pagination;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\V1\ModelResource;
use App\Http\Middleware\EnforceJsonApi;
use App\Http\Requests\Api\V1\ResourceRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        private readonly ResourceMetadataCollectionFactoryInterface $resourceMetadata,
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
            return $this->collection($operation, $context, $request, $mapper, $parent);
        }

        if ($parent !== null) {
            return $this->related($request, $mapper, $resource, ...$parent);
        }

        $model = $this->modelClass($operation)::query()->find($key);
        if ($model === null) {
            return null;
        }
        Gate::forUser($request->user())->authorize('view', $model);

        return $resource::fromModel($model, $mapper);
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  array{0: Link, 1: Model}|null  $parent
     */
    private function collection(Operation $operation, array $context, ResourceRequest $request, ModelMapper $mapper, ?array $parent): Paginator
    {
        $modelClass = $this->modelClass($operation);
        Gate::forUser($request->user())->authorize('viewAny', $modelClass);

        $query = $modelClass::query()->hasAccess($request->user()); // @phpstan-ignore method.notFound (every v1 model has the hasAccess scope)
        if ($parent !== null) {
            [$link, $model] = $parent;
            $query->whereBelongsTo($model, $link->getToProperty());
        }

        $this->validateFilters($request, $operation, $query);
        $query = $this->filters->apply($query, [], $operation, $context);
        $query->orderBy($query->getModel()->getQualifiedKeyName());

        $paginator = $query->paginate(
            perPage: $this->pagination->getLimit($operation, $context),
            page: $this->pagination->getPage($context),
        );
        $paginator->getCollection()->withRelationshipAutoloading();

        $resource = $operation->getClass();
        assert(is_a($resource, ModelResource::class, true));

        return new Paginator($paginator->through(fn (Model $model) => $resource::fromModel($model, $mapper)));
    }

    /**
     * The to-one related resource, such as the device of a port.
     * An empty relationship is null data. A key without a model, such as the device of an orphaned port, is not found.
     */
    /**
     * @param  class-string<ModelResource>  $resource
     */
    private function related(ResourceRequest $request, ModelMapper $mapper, string $resource, Link $link, Model $parent): ModelResource|JsonResponse|null
    {
        $relationship = (string) $link->getFromProperty();
        $related = $parent->getRelationValue($relationship);

        if ($related instanceof Model) {
            Gate::forUser($request->user())->authorize('view', $related);

            return $resource::fromModel($related, $mapper);
        }

        $relation = $parent->$relationship();
        if ($relation instanceof BelongsTo && ! empty($parent->getAttribute($relation->getForeignKeyName()))) {
            return null;
        }

        return new JsonResponse([
            'links' => ['self' => $request->fullUrl()],
            'data' => null,
            'jsonapi' => ['version' => EnforceJsonApi::VERSION],
        ]);
    }

    private function parentModel(ResourceRequest $request, Link $link, mixed $key): Model
    {
        $parent = $this->modelClass($this->resourceMetadata->create($link->getFromClass())->getOperation())::query()->findOrFail($key);
        Gate::forUser($request->user())->authorize('view', $parent);

        return $parent;
    }

    /**
     * @param  class-string<ModelResource>  $resource
     */
    private function validateIncludes(ResourceRequest $request, string $resource): void
    {
        $unsupported = array_diff($request->listParameter('include'), $resource::relationships());

        if ($unsupported) {
            throw ValidationException::withMessages(['include' => 'Unsupported include: ' . implode(', ', $unsupported)])->status(400);
        }
    }

    /**
     * @param  Builder<covariant Model>  $query
     */
    private function validateFilters(ResourceRequest $request, Operation $operation, Builder $query): void
    {
        $validator = Validator::make($request->only('filter'), $query->getModel()::filterValidationRules()); // @phpstan-ignore staticMethod.notFound (Filterable)
        if ($validator->fails()) {
            throw (new ValidationException($validator))->status(400);
        }

        $supported = array_map(fn ($parameter) => $parameter->getKey(), iterator_to_array($operation->getParameters() ?? []));
        foreach (array_keys((array) $request->input('filter', [])) as $name) {
            if (! in_array("filter[$name]", $supported, true)) {
                throw ValidationException::withMessages(["filter.$name" => "Unsupported filter: $name"])->status(400);
            }
        }
    }

    /**
     * @return class-string<Model>
     */
    private function modelClass(Operation $operation): string
    {
        $resource = $operation->getClass();
        assert(is_a($resource, ModelResource::class, true));

        return $resource::model();
    }
}
