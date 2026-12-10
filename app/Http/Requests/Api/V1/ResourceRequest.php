<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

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
