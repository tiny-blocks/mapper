<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings;

use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\Metadata\ClassNames;
use TinyBlocks\Mapper\Mapping;

final class MappingRegistry
{
    /** @var array<string, Mapping|null> */
    private array $resolved = [];

    /** @param array<string, Mapping> $mappings */
    public function __construct(private readonly array $mappings)
    {
    }

    public function find(string $type): ?Mapping
    {
        if ($this->mappings === []) {
            return null;
        }

        if (!array_key_exists($type, $this->resolved)) {
            $this->resolved[$type] = new RegisteredMappings(mappings: $this->mappings)->ruleOf(type: $type);
        }

        return $this->resolved[$type];
    }

    public function caseOf(string $type): CaseMapping
    {
        $rule = ($this->mappings[$type] ?? null);

        return $rule instanceof CaseMapping ? $rule : new StructuredMapping();
    }

    public function builderOf(string $type): ?Mapping
    {
        $rule = $this->find(type: $type);

        return $rule instanceof SubtypeCase ? $rule->rule : $rule;
    }

    public function mapsToRow(string $type): bool
    {
        return $this->find(type: $type) instanceof LayoutMapping;
    }

    public function opensLists(string $type, Engine $engine): bool
    {
        $rule = $this->find(type: $type);

        return $rule instanceof ValueMapping && $rule->opensLists(type: $type, engine: $engine);
    }

    public function mapsToScalar(string $type): bool
    {
        return $this->find(type: $type) instanceof CodecMapping;
    }

    public function classesBuiltInto(string $type): ClassNames
    {
        $rule = $this->builderOf(type: $type);

        return match (true) {
            is_null($rule),
            $rule instanceof SubtypeMapping,
            $rule instanceof StructuredMapping => ClassNames::builtInto(type: $type, factory: null),
            $rule instanceof LayoutMapping     => ClassNames::builtInto(type: $type, factory: $rule->factory),
            $rule instanceof FactoryMapping    => ClassNames::ofParameters(type: $type, method: $rule->method),
            default                            => ClassNames::none()
        };
    }
}
