<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\MissingKeys;

final readonly class NestedNode implements LayoutNode
{
    private array $columns;

    private array $children;

    public function __construct(LayoutChild ...$children)
    {
        $columns = [];

        foreach ($children as $child) {
            array_push($columns, ...$child->node->columns());
        }

        $this->columns = $columns;
        $this->children = $children;
    }

    public function read(array $row, MissingKeys $missingKeys): array
    {
        $nested = [];

        foreach ($this->children as $child) {
            if (!$child->property->isComputed()) {
                $nested[$child->sourceKey] = $child->read(row: $row, missingKeys: $missingKeys);
            }
        }

        return $nested;
    }

    public function write(mixed $value, Context $context): array
    {
        $flat = [];

        foreach ($context->retainFields(fields: $this->children) as $child) {
            $extracted = $child->property->initializedValueOf(instance: $value);

            foreach ($child->node->write(value: $extracted, context: $context) as $column => $entry) {
                $flat[$column] = $entry;
            }
        }

        return $flat;
    }

    public function columns(): array
    {
        return $this->columns;
    }

    public function isNullIn(array $row): bool
    {
        return array_all($this->children, static fn(LayoutChild $child): bool => $child->node->isNullIn(row: $row));
    }

    public function arguments(array $row, MissingKeys $missingKeys, ValueReader $valueReader): array
    {
        $arguments = [];

        foreach ($this->children as $child) {
            if (!$child->node->isPresentIn(row: $row)) {
                continue;
            }

            $arguments[$child->property->name] = $child->property->resolve(
                value: $child->read(row: $row, missingKeys: $missingKeys),
                reader: $valueReader
            );
        }

        return $arguments;
    }

    public function isPresentIn(array $row): bool
    {
        return array_any($this->children, static fn(LayoutChild $child): bool => $child->node->isPresentIn(row: $row));
    }
}
