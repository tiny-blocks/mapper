<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\MissingKeys;

use function array_filter;
use function array_map;
use function in_array;

final readonly class NestedNode implements LayoutNode
{
    private Columns $columns;

    private array $children;

    private array $written;

    private array $hydrated;

    public function __construct(LayoutChild ...$children)
    {
        $this->columns = Columns::joining(
            ...array_map(static fn(LayoutChild $child): Columns => $child->columns, $children)
        );
        $this->children = $children;
        $this->written = array_filter(
            $children,
            static fn(LayoutChild $child): bool => !$child->property->isWriteOnly()
        );
        $this->hydrated = array_filter(
            $children,
            static fn(LayoutChild $child): bool => !$child->property->isComputed()
        );
    }

    public function read(array $row, MissingKeys $missingKeys): array
    {
        $nested = [];

        foreach ($this->hydrated as $child) {
            if (!$child->isLeftOutOf(row: $row)) {
                $nested[$child->sourceKey] = $child->read(row: $row, missingKeys: $missingKeys);
            }
        }

        return $nested;
    }

    public function write(mixed $value, Context $context): array
    {
        $flat = [];

        foreach ($context->retainFields(fields: $this->written) as $child) {
            $extracted = $child->property->initializedValueOf(instance: $value);

            foreach ($child->node->write(value: $extracted, context: $context) as $column => $entry) {
                $flat[$column] = $entry;
            }
        }

        return $flat;
    }

    public function columns(): Columns
    {
        return $this->columns;
    }

    public function arguments(array $row, MissingKeys $missingKeys, ValueReader $valueReader): array
    {
        $arguments = [];

        foreach ($this->children as $child) {
            if (!$child->columns->arePresentIn(row: $row)) {
                continue;
            }

            $arguments[$child->property->name] = $child->property->resolve(
                value: $child->read(row: $row, missingKeys: $missingKeys),
                reader: $valueReader
            );
        }

        return $arguments;
    }

    public function withoutUnset(array $row, array $keys, array $entries): array
    {
        foreach ($this->hydrated as $child) {
            if (in_array($child->sourceKey, $keys, true) && $child->isUnsetIn(row: $row)) {
                unset($entries[$child->sourceKey]);
            }
        }

        return $entries;
    }
}
