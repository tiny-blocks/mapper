<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Refusal;
use TypeError;
use ValueError;

final readonly class CollectionReader
{
    public function __construct(private ElementReader $elementReader)
    {
    }

    public function read(array $source, ClassDescriptor $descriptor): object
    {
        $type = $descriptor->type;
        $elementType = $descriptor->elementType;

        if (is_null($elementType)) {
            return $type::createFrom(elements: $source);
        }

        $elements = [];

        foreach ($source as $key => $element) {
            try {
                $elements[$key] = $this->elementReader->read(type: $elementType, element: $element);
            } catch (UnmappableSource | TypeError | ValueError $failure) {
                throw Refusal::ofElement(key: $key, type: $type)->causedBy(failure: $failure);
            }
        }

        return $type::createFrom(elements: $elements);
    }
}
