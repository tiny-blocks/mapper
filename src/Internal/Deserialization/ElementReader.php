<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;

final readonly class ElementReader
{
    public function __construct(private Engine $engine, private ValueReader $valueReader)
    {
    }

    public function read(string $type, mixed $element): object
    {
        $isDocument = is_string($element) && !Descriptors::of(type: $type)->kind->hasScalarForm();

        return $isDocument
            ? $this->engine->read(type: $type, source: $element)
            : $this->valueReader->resolve(type: $type, value: $element);
    }
}
