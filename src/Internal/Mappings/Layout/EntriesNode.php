<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Internal\MissingKeys;

final readonly class EntriesNode implements LayoutNode
{
    public function __construct(private NestedNode $node)
    {
    }

    public function read(array $row, MissingKeys $missingKeys): LayoutEntries
    {
        return new LayoutEntries(values: $this->node->read(row: $row, missingKeys: $missingKeys));
    }

    public function write(mixed $value, Context $context): array
    {
        return $this->node->write(value: $value, context: $context);
    }

    public function columns(): Columns
    {
        return $this->node->columns();
    }
}
