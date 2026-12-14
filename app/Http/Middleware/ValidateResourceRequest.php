<?php

namespace App\Http\Middleware;

use App\Http\Requests\Api\V1\ResourceRequest;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validates the JSON:API query parameters of a v1 resource, see ResourceRequest.
 * API Platform reads them before ModelProvider runs, so invalid ones must be rejected first.
 */
class ValidateResourceRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        app(ResourceRequest::class); // validated when resolved

        return $next($request);
    }
}
