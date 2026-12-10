<?php

/*
 * API Platform serves the v1 API, see app/ApiResource/V1 and routes/api-v1.php.
 * Only the JSON:API format is enabled. The generated documentation, entrypoint,
 * GraphQL and MCP endpoints are not used, the specification is resources/openapi/v1.yaml.
 */

use ApiPlatform\Metadata\UrlGeneratorInterface;
use App\Http\Requests\Api\V1\ResourceRequest;

return [
    'title' => 'LibreNMS API',
    'version' => '1',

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
        'pagination_enabled' => true,
        'pagination_partial' => false,
        'pagination_client_enabled' => false,
        'pagination_client_items_per_page' => true,
        'pagination_client_partial' => false,
        'pagination_items_per_page' => ResourceRequest::DEFAULT_PAGE_SIZE,
        'pagination_maximum_items_per_page' => ResourceRequest::MAX_PAGE_SIZE,
        'route_prefix' => '/api/v1',
        'middleware' => [],
    ],

    // JSON:API page[number] and page[size]
    'pagination' => [
        'page_parameter_name' => 'number',
        'enabled_parameter_name' => 'pagination',
        'items_per_page_parameter_name' => 'size',
        'partial_parameter_name' => 'partial',
    ],

    'jsonapi' => [
        'use_iri_as_id' => false,
        'allow_client_generated_id' => false,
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

    'url_generation_strategy' => UrlGeneratorInterface::ABS_URL,

    // metadata is built per request, updates (daily.sh) don't clear the cache store
    'cache' => 'array',

    'serializer' => [
        'hydra_prefix' => false,
    ],

    // FormatJsonApiError renders the errors
    'error_handler' => [
        'extend_laravel_handler' => false,
    ],
];
