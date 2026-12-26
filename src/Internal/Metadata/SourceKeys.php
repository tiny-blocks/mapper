<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use TinyBlocks\Mapper\NamingStrategy;

final class SourceKeys
{
    private array $keys = [];

    public function __construct(private readonly NamingStrategy $naming)
    {
    }

    public function of(ClassDescriptor $descriptor): array
    {
        return $this->keys[$descriptor->type] ??= array_map(
            fn(DeclaredProperty $property): string => $this->naming->toSourceKey(propertyName: $property->name),
            $descriptor->declaredProperties
        );
    }

    public function firstOf(ClassDescriptor $descriptor): string
    {
        return (array_first($this->of(descriptor: $descriptor)) ?? '');
    }
}
