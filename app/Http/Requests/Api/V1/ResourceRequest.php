<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\InputBag;

/**
 * JSON:API query parameters for a v1 resource: include, fields, sort, filter and page.
 * Invalid parameters are a 400 Bad Request, as JSON:API requires. The ModelProvider
 * rejects unsupported includes and filters, the SortFilter unsupported sorts.
 *
 * Filters use the Filterable operators: filter[name][operator]=value,
 * filter[name]=value is short for the eq operator.
 */
class ResourceRequest extends FormRequest
{
    public const int DEFAULT_PAGE_SIZE = 50;
    public const int MAX_PAGE_SIZE = 500;

    /**
     * Only the query string, the parameters API Platform reads. A GET body has no meaning.
     */
    protected function getInputSource(): InputBag
    {
        return $this->query;
    }

    protected function prepareForValidation(): void
    {
        $filters = $this->input('filter');

        if (is_array($filters)) {
            $this->merge(['filter' => array_map(self::filterOperators(...), $filters)]);
        }
    }

    /**
     * The operators of filter[name], where filter[name]=value is short for filter[name][eq]=value.
     *
     * @return array<mixed>
     */
    public static function filterOperators(mixed $value): array
    {
        return is_array($value) ? $value : ['eq' => $value];
    }

    /**
     * A parameter value as API Platform reads it from the query string, trimmed as
     * Laravel trims the input this request validates.
     */
    public static function trim(mixed $value): mixed
    {
        return match (true) {
            is_string($value) => Str::trim($value),
            is_array($value) => array_map(self::trim(...), $value),
            default => $value,
        };
    }

    /**
     * A 400 Bad Request for an invalid query parameter, such as filter.hostname.
     */
    public static function badParameter(string $parameter, string $message): ValidationException
    {
        return ValidationException::withMessages([$parameter => $message])->status(400);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'include' => ['sometimes', 'string'],
            'fields' => ['sometimes', 'array'],
            'fields.*' => ['nullable', 'string'],
            'sort' => ['sometimes', 'string'],
            'filter' => ['sometimes', 'array'],
            'page' => ['sometimes', 'array:number,size'],
            'page.number' => ['integer', 'min:1'],
            'page.size' => ['integer', 'min:1', 'max:' . self::MAX_PAGE_SIZE],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new ValidationException($validator)->status(400);
    }

    /**
     * @return list<string>
     */
    public function listParameter(string $key): array
    {
        return array_values(array_filter(explode(',', $this->string($key)->toString())));
    }
}
