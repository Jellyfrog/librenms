<?php

namespace App\State\Api\V1;

use ApiPlatform\State\Pagination\PaginatorInterface;
use ArrayObject;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * API Platform's JSON:API collection documents, with pagination links that end at the last page.
 * A page past the last one, such as after rows were deleted, has no next page and the last page
 * as its previous page.
 */
final readonly class CollectionNormalizer implements NormalizerInterface, NormalizerAwareInterface
{
    public function __construct(private NormalizerInterface&NormalizerAwareInterface $normalizer)
    {
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<mixed>|string|int|float|bool|ArrayObject<array-key, mixed>|null
     */
    public function normalize(mixed $data, ?string $format = null, array $context = []): array|string|int|float|bool|ArrayObject|null
    {
        $document = $this->normalizer->normalize($data, $format, $context);

        if ($data instanceof PaginatorInterface && is_array($document) && isset($document['links']['last']) && $data->getCurrentPage() > $data->getLastPage()) {
            $document['links']['prev'] = $document['links']['last'];
            unset($document['links']['next']);
        }

        return $document;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $this->normalizer->supportsNormalization($data, $format, $context);
    }

    /**
     * @return array<class-string|'*'|'object'|string, bool|null>
     */
    public function getSupportedTypes(?string $format): array
    {
        return $this->normalizer->getSupportedTypes($format);
    }

    public function setNormalizer(NormalizerInterface $normalizer): void
    {
        $this->normalizer->setNormalizer($normalizer);
    }
}
