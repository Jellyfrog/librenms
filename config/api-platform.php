<?php

/*
 * API Platform serves the v1 API, see app/ApiResource/V1 and routes/api-v1.php.
 * Only the JSON:API format is enabled. The generated documentation, entrypoint,
 * GraphQL and MCP endpoints are not used, the specification is resources/openapi/v1.yaml.
 */

use App\Http\Requests\Api\V1\ResourceRequest;

return [
    'resources' => [
        app_path('ApiResource'),
    ],

    // EnforceJsonApi negotiates the media type and asks Laravel for JSON
    'formats' => [
        'jsonapi' => ['application/vnd.api+json', 'application/json'],
    ],
    'patch_formats' => [],
    'docs_formats' => [],
    'error_formats' => [
        'jsonapi' => ['application/vnd.api+json'],
    ],

    'defaults' => [
        'pagination_client_items_per_page' => true,
        'pagination_items_per_page' => ResourceRequest::DEFAULT_PAGE_SIZE,
        'pagination_maximum_items_per_page' => ResourceRequest::MAX_PAGE_SIZE,
        'route_prefix' => '/api/v1',
    ],

    // JSON:API page[number] and page[size]
    'pagination' => [
        'page_parameter_name' => 'number',
        'items_per_page_parameter_name' => 'size',
    ],

    'graphql' => [
        'enabled' => false,
    ],

    // resources name their attributes as they are serialized
    'name_converter' => null,

    'redoc' => ['enabled' => false],
    'scalar' => ['enabled' => false],
    'swagger_ui' => ['enabled' => false],
    'enable_entrypoint' => false,
    'mcp' => ['enabled' => false],

    // metadata is built per request, updates (daily.sh) don't clear the cache store
    'cache' => 'array',

    'serializer' => [
        // timestamps in UTC, whatever the application timezone, as Carbon's toISOString(): 2024-01-01T12:34:56.000000Z
        'datetime_format' => 'Y-m-d\TH:i:s.up',
        'datetime_timezone' => 'UTC',
    ],

    // FormatJsonApiError renders the errors
    'error_handler' => [
        'extend_laravel_handler' => false,
    ],
];
