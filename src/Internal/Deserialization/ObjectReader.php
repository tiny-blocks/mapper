<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Source;

final readonly class ObjectReader
{
    public function __construct(private Hydrator $hydrator, private CollectionReader $collections)
    {
    }

    public function read(mixed $source, ClassDescriptor $descriptor): object
    {
        $entries = is_array($source) ? $source : Source::normalize(source: $source);

        return $descriptor->isCollection()
            ? $this->collections->read(source: $entries, descriptor: $descriptor)
            : $this->hydrator->build(source: $entries, descriptor: $descriptor);
    }
}
