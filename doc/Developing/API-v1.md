# API v1

The v1 API follows [JSON:API v1.1](https://jsonapi.org/format/1.1/). This page
covers the conventions that keep its endpoints consistent and how to add one.
See [API v1](../API/v1.md) for how to open the built-in reference and find its
OpenAPI source.

## Building blocks

| Piece | Location |
|-------|----------|
| Routes | `routes/api-v1.php`, served under `/api/v1` and named `api.v1.*` |
| Middleware | the `api.v1` group in `bootstrap/app.php`: JSON:API errors, content negotiation and reserved query parameters, the `api.v1.enabled` switch |
| Resources | `app/ApiResource/V1/`, [API Platform](https://api-platform.com/docs/laravel/) resources implementing `ModelResource` |
| Reading models | `App\State\Api\V1\ModelProvider`, with the filters in `App\State\Api\V1\Filter` |
| Query parameters | `App\Http\Requests\Api\V1\ResourceRequest`, validated by `ValidateResourceRequest` before API Platform reads them: `include`, `fields`, `sort`, `filter`, `page` |
| Other endpoints | `app/Http/Controllers/Api/V1/`, such as `/health` and `/system` |
| API Platform | `config/api-platform.php` and `App\Providers\ApiPlatformServiceProvider` |

Routes are public unless they are inside the `auth:sanctum` and `can:api.access`
group in the route file. Every operation of a resource is listed there, with its
operation name as the route name. `ApiV1RoutesTest` checks they match.

A resource is a plain class: its public properties are the attributes in output
order, and its to-one relationships, typed as other resources. `fromModel()` maps
an Eloquent model to it. `ModelProvider` authorizes with the model's policy, the
same one the web UI uses, and scopes lists with the model's `hasAccess` scope.

A resource names the filters and sorts it supports as API Platform parameters, by
API name, mapping each to its column. Filters apply the model's `Filterable`
operators and custom filter methods, such as `filterIfDuplex()`; the model's
`$filterable` list is not used. Every list can also be filtered by `id` and the key
of each to-one relationship, such as `filter[device]`, and by `search` when the
model has a `filterSearch()` method. `filter[search]=value` matches a substring,
other `filter[name]=value` filters are equality. `BooleanFilter` and
`MacAddressFilter` convert filter values to the stored form:

```php
#[ApiResource(
    shortName: 'devices',
    operations: [
        new GetCollection(uriTemplate: '/devices', name: 'api.v1.devices.index'),
        new Get(uriTemplate: '/devices/{device}', name: 'api.v1.devices.show', uriVariables: ['device' => new Link(fromClass: self::class, identifiers: ['id'])]),
    ],
    normalizationContext: ['skip_null_values' => false],
    provider: ModelProvider::class,
    parameters: [
        'fields' => new QueryParameter(provider: SparseFieldsetProvider::class),
        'filter[hostname]' => new QueryParameter(filter: new FilterableFilter('hostname')),
        'filter[isMonitored]' => new QueryParameter(filter: new BooleanFilter('disabled', inverted: true)),
        'sort' => new QueryParameter(filter: new SortFilter(['hostname' => 'hostname'])),
    ],
)]
final class Device implements ModelResource
```

Unsupported or invalid query parameters are a `400` that names the parameter.
An endpoint specific query parameter needs a character other than a–z, such as
`withCounts`, all lowercase names are reserved by JSON:API.

Documents are API Platform's JSON:API documents. Resource links are paths, such as
`/api/v1/devices/1`. A document with only `meta`, such as `/system`, is a `MetaDocument`.
Errors are formatted by `FormatJsonApiError`.

Routes and config are cached on container start, so clear them after changing
endpoints (`php artisan route:clear`, `php artisan config:clear`) and check the
result with `php artisan route:list --path=api/v1`.

## Naming

1. **camelCase** for attribute and relationship names: `system_name` → `systemName`.
   Endpoints use kebab-case: `/port-groups`.
2. **No abbreviations.** Write words out: `sysDescr` → `systemDescription`,
   `ifOperStatus` → `interfaceOperationalStatus`, `ospfNbr` → `ospfNeighbor`,
   `srcAddr` → `sourceAddress`, `serial` → `serialNumber`. Acronyms stay short
   (`ospf`, `fdb`, `mac`, `bgp`, `ip`).
   `if` is not an acronym, expand it to `interface`. `sys` expands to `system`.
3. **No object prefix** on a model's own endpoint, applied after expanding:
   `sensorClass` on `/sensors` → `class`, `storageSize` on `/storage` → `size`.
   A port is an interface, so `ifOperStatus` on `/ports` → `operationalStatus`.
   Keep the prefix when the bare name is reserved: a device's `type` is `deviceType`,
   a port's `ifType` is `interfaceType`.
   Well known SNMP identifiers keep their exact name: `ifIndex`, `sysObjectID`.
   Descriptive values still expand: `sysDescr` → `systemDescription`.
4. **`id` and `type` are reserved.** `id` is the primary key of the model,
   `type` is the endpoint name (`devices`).
5. **Plural** names for lists, singular otherwise.
6. **Booleans** start with `is`, `has` or similar, in the positive form:
   `disabled` → `isEnabled`, `disable_notify` → `isAlertingEnabled`.
7. **Timestamps** end in `At`: `last_polled` → `lastPolledAt`.
   Use `createdAt` and `updatedAt` for when the record was created and last changed,
   not `receivedAt`, `datetime` or `timestamp`. Other names only for times that
   don't map to those, such as `outageStartAt` and `outageEndAt`.
8. **Reserved members** can't be attribute or relationship names: `id`, `type`, `data`,
   `attributes`, `relationships`, `links`, `meta`, `included`, `errors`, `jsonapi`.
9. **No units in names.** Document them instead: `uptimeSeconds` → `uptime` (seconds).
10. **Reuse names** already used elsewhere in v1 for the same meaning, such as
    `ipAddress` and `macAddress`. Name a field for what users call it: the
    `description` a user enters is a device's purpose and a port's ifAlias.

## Endpoints

- Endpoints are plural unless that would confuse (`/devices`, `/storage`),
  and match the resource `type`. Singletons such as `/system` stay singular.
- Actions include a verb, and a noun when acting on another model, in kebab-case
  like every other path segment: `/alerts/{id}/acknowledge`,
  `/devices/{id}/acknowledge-alerts`.
- Related resources may be grouped under a section prefix, in kebab-case, such as
  the routing resources under `/routing` (`/routing/isis-adjacencies`). The resource
  `type` and route names stay the bare name (`isis-adjacencies`,
  `api.v1.isis-adjacencies.show`).

## Relationships

- Use relationships, not foreign key attributes: a port has `relationships.device`,
  not `deviceId`.
- A to-one relationship always has its resource identifier as `data`, and may be
  included with `include`. Its related resource is also served under its owner,
  named after the relationship in kebab-case: `/ports/{id}/device`, an operation of
  the related resource with a `Link` from the owner's Eloquent relation.
- `relationships()` lists the to-one relationships and whether they are required.
  An empty optional relationship is `200` with null data, such as the port of an
  entry learned on an unknown port. A missing required relationship is a `404`,
  such as a port's device: a missing device is a broken record.
- A to-many relationship is not a relationship member, it is a paginated
  endpoint such as `/devices/{id}/ports`, a collection operation of the related
  resource with a `Link` from the owner's Eloquent relation.
- Related resources are authorized with their own policy. One the user may not
  view is `null`, so a relationship never shows a record its own endpoint would refuse.

## Metrics

Resources hold current state only. Time series, counters and rates are not
attributes, they will be served under a separate `/api/v1/metrics` prefix, queried
by metric and the resource they belong to. A resource may link to its metrics.

## Versioning

v1 is in beta and may still change. Once it is final, its shape is frozen and
changes follow these rules.

Not breaking, no new version: adding attributes, relationships, endpoints,
filters, sorts or optional parameters. Clients must ignore members they don't know.

Breaking, needs a new version: renaming or removing anything, changing a
value's type, unit or meaning, changing defaults, or rejecting a request that
used to work.

Once v1 is final:

- The major version stays in the URL (`/api/v1`). Versions within it are dates
  matching a LibreNMS release, selected with a `LibreNMS-Api-Version` request
  header. Unknown versions are a `400`.
- A request without the header gets the first final version, so a client that
  never opts in never changes. Responses echo the version they used in the same
  header and send `Vary: LibreNMS-Api-Version`.
- The code only builds the latest shape. Each breaking change adds a downgrade
  step that turns the new shape into the previous one. Older versions run the
  steps from newest to oldest, so providers and resources never check the version.
- Downgrades apply to the output, so request-side changes (filter and sort names,
  defaults, status codes) check the version in the provider or filter. Prefer adding a
  new name over changing an old one.
- Every document must go through one place for downgrades to apply: API Platform's
  serializer, `MetaDocument` and `FormatJsonApiError`. Don't build v1 JSON by hand
  in a controller. The only exception is the empty related document `{"data": null}`
  in `ModelProvider`.
- Retiring a version announces it with `Deprecation` and `Sunset` response headers
  first.

`jsonapi.version` is the JSON:API spec version, not the LibreNMS API version.

## Testing

Keep `resources/openapi/v1.yaml` in sync when adding or changing an endpoint.
The in-app reference renders this file and serves it as JSON with the URL of
the current installation. CI lints the specification and compares its
operations with the registered v1 routes.

The reference uses Scalar's standalone browser bundle in
`html/js/scalar-api-reference-1.84.0.min.js`. To update it, use
`dist/browser/standalone.js` from the pinned `@scalar/api-reference` npm release,
drop the source map comment, and update the version in the Blade view and its test.

Feature tests live in `tests/Feature/Api/V1/`. Cover the document shape, access
for a limited user and each supported sort and filter.

Each resource has a test that asserts its exact attribute and relationship
names. When it fails, decide whether the change is additive (update the test) or
breaking (needs a new version once v1 is final).
