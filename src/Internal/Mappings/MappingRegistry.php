<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings;

use TinyBlocks\Mapper\Mapping;

final class MappingRegistry
{
    private array $resolved = [];

    public function __construct(private readonly array $mappings)
    {
    }

    public function find(string $type): ?Mapping
    {
        if ($this->mappings === []) {
            return null;
        }

        if (!array_key_exists($type, $this->resolved)) {
            $this->resolved[$type] = ($this->mappings[$type] ?? array_find(
                $this->mappings,
                static fn(Mapping $mapping, string $registeredType): bool => is_a($type, $registeredType, true)
            ));
        }

        return $this->resolved[$type];
    }

    public function mapsToScalar(string $type): bool
    {
        return $this->find(type: $type) instanceof CodecMapping;
    }
}
