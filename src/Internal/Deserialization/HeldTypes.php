<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Internal\Mappings\MappingRegistry;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\Internal\Metadata\Kind;

use function is_null;

final readonly class HeldTypes
{
    public function __construct(private MappingRegistry $registry)
    {
    }

    public function haveRule(ClassDescriptor $descriptor): bool
    {
        $property = $descriptor->kind === Kind::WRAPPER ? $descriptor->singleProperty : null;
        $held = $property?->type->className();

        return !is_null($held) && (!is_null($this->registry->find(type: $held))
            || $this->haveRule(descriptor: Descriptors::of(type: $held)));
    }

    public function acceptNull(ClassDescriptor $descriptor): bool
    {
        $property = $descriptor->kind === Kind::WRAPPER ? $descriptor->singleProperty : null;
        $held = $property?->type->className();
        $isNullableHeld = !is_null($held)
            && is_null($this->registry->find(type: $held))
            && $this->acceptNull(descriptor: Descriptors::of(type: $held));

        return $property?->isComputed() === false && ($isNullableHeld || $property->acceptsNull());
    }
}
