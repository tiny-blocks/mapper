<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\JsonColumn;

final readonly class LayoutCodec
{
    private LayoutTrees $trees;

    public function __construct(array $paths)
    {
        $this->trees = new LayoutTrees(overrides: array_map(
            static fn(mixed $entry): LayoutNode => $entry instanceof JsonColumn
                ? new JsonColumnNode(column: $entry->column)
                : new ColumnNode(column: $entry),
            $paths
        ));
    }

    public function decode(array $row, Context $context): array
    {
        $tree = $this->trees->treeFor(context: $context);
        $keyPolicy = $context->keyPolicy();
        $keyPolicy->unknownKeys->report(keys: $tree->columns(), type: $context->targetType(), source: $row);

        return $tree->read(row: $row, missingKeys: $keyPolicy->missingKeys);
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
