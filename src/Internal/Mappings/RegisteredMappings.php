<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings;

use TinyBlocks\Mapper\Mapping;

final readonly class RegisteredMappings
{
    /** @param array<string, Mapping> $mappings */
    public function __construct(private array $mappings)
    {
    }

    public function ruleOf(string $type): ?Mapping
    {
        $registered = array_key_exists($type, $this->mappings) ? $type : array_find_key(
            $this->mappings,
            static fn(Mapping $mapping, string $registeredType): bool => is_a($type, $registeredType, true)
        );
        $rule = is_null($registered) ? null : $this->mappings[$registered];

        if (!$rule instanceof CaseMapping) {
            return $rule;
        }

        $subtype = array_find(
            $this->mappings,
            static fn(Mapping $mapping): bool => $mapping instanceof SubtypeMapping
                && $mapping->covers(type: $registered)
        );

        return $subtype instanceof SubtypeMapping ? new SubtypeCase(rule: $rule, subtype: $subtype) : $rule;
    }
}
