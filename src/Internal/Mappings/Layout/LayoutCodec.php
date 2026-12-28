<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use Closure;
use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Metadata\ClassNames;
use TinyBlocks\Mapper\JsonColumn;

use function array_map;

final readonly class LayoutCodec
{
    private LayoutTrees $trees;

    /**
     * @param array<string, JsonColumn|string> $paths
     * @param Closure(string): ClassNames $classes
     */
    public function __construct(array $paths, Closure $classes)
    {
        $overrides = array_map(
            static fn(JsonColumn|string $entry): LayoutNode => $entry instanceof JsonColumn
                ? new JsonColumnNode(column: $entry->column)
                : new ColumnNode(column: $entry),
            $paths
        );
        $this->trees = new LayoutTrees(classes: $classes, overrides: $overrides);
    }

    public function decode(array $row, Context $context, array $defaulted): array
    {
        $tree = $this->trees->treeFor(context: $context);
        $keyPolicy = $context->keyPolicy();
        $keyPolicy->unknownKeys->report(keys: $tree->columns()->names, type: $context->targetType(), source: $row);

        $entries = $tree->read(row: $row, missingKeys: $keyPolicy->missingKeys);

        return $defaulted === [] ? $entries : $tree->withoutUnset(row: $row, keys: $defaulted, entries: $entries);
    }

    public function encode(Context $context, object $instance): array
    {
        return $this->trees->treeFor(context: $context)->write(value: $instance, context: $context);
    }

    public function arguments(array $row, Context $context, ValueReader $valueReader): array
    {
        return $this->trees->treeFor(context: $context)->arguments(
            row: $row,
            missingKeys: $context->keyPolicy()->missingKeys,
            valueReader: $valueReader
        );
    }
}
