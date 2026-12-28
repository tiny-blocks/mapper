<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use Exception;
use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnknownSubtype;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Refusal;
use TypeError;
use ValueError;

use function is_null;

final readonly class CollectionBuilder implements ObjectBuilder
{
    public function __construct(
        private ObjectBuilder $builder,
        private ClassDescriptor $descriptor,
        private ValueReader $valueReader
    ) {
    }

    public function fromValue(mixed $value): object
    {
        return $this->builder->fromValue(value: $value);
    }

    public function fromEntries(array $source): object
    {
        $type = $this->descriptor->type;
        $elements = [];
        $elementType = $this->descriptor->elementType;

        foreach (is_null($elementType) ? [] : $source as $key => $element) {
            try {
                $elements[$key] = $this->valueReader->resolveElement(type: $elementType, element: $element);
            } catch (UnexpectedKey | UnknownSubtype | UnmappableSource | TypeError | ValueError $failure) {
                throw Refusal::ofElement(key: $key, type: $type)->causedBy(failure: $failure);
            }
        }

        try {
            return $type::createFrom($elements + $source);
        } catch (Exception $failure) {
            $refusal = Refusal::ofType(type: $type);

            throw $this->valueReader->invalidValues->failureOf(refusal: $refusal, failure: $failure);
        }
    }
}
