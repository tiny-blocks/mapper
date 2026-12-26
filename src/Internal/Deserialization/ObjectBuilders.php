<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;

final readonly class ObjectBuilders
{
    public function __construct(private Hydrator $hydrator, private FactoryBuilder $factories)
    {
    }

    public function of(ClassDescriptor $descriptor): ObjectBuilder
    {
        return is_null($descriptor->factory) ? $this->hydrator : $this->factories;
    }
}
