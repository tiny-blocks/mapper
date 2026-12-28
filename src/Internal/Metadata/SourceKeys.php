<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use TinyBlocks\Mapper\NamingStrategy;

use function array_diff;
use function array_map;

final class SourceKeys
{
    /** @var array<string, array<string, string>> */
    private array $keys = [];

    public function __construct(private readonly NamingStrategy $naming)
    {
    }

    /** @return array<string, string> */
    public function of(ClassDescriptor $descriptor): array
    {
        return $this->keys[$descriptor->type] ??= array_map(
            fn(DeclaredProperty $property): string => $this->naming->toSourceKey($property->name),
            $descriptor->declaredProperties
        );
    }

    /**
     * @param array<int, string> $keys
     * @return array<int, string>
     */
    public function unclaimedBy(array $keys, ClassDescriptor $descriptor): array
    {
        return match (true) {
            $descriptor->takesAnyArray()       => [],
            $descriptor->kind->refusesArrays() => $keys,
            default                            => array_diff($keys, $this->of(descriptor: $descriptor))
        };
    }
}
