<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Internal\MissingKeys;

/**
 * Reads from a flat row or writes back into one for a single position of the layout tree.
 */
interface LayoutNode
{
    /**
     * Reads the value backing this position from the flat row.
     *
     * @param array<int|string, mixed> $row The flat input row.
     * @param MissingKeys $missingKeys What happens when a column has neither a value nor a default.
     * @return mixed The value resolved at this position, either a leaf or a nested map.
     * @throws UnmappableSource If a column is malformed, or absent while missing keys are rejected.
     */
    public function read(array $row, MissingKeys $missingKeys): mixed;

    /**
     * Writes the value backing this position into one or more flat columns.
     *
     * @param mixed $value The instance-side value to serialize.
     * @param Context $context The engine's internal context.
     * @return array<string, mixed> The flat key-value pairs to merge into the flat row.
     */
    public function write(mixed $value, Context $context): array;

    /**
     * Returns the columns backing this position.
     *
     * @return list<string> The column names.
     */
    public function columns(): array;

    /**
     * Tells whether every column backing this position is null or absent in the flat row.
     *
     * @param array<int|string, mixed> $row The flat input row.
     * @return bool True when no backing column holds a value, false otherwise.
     */
    public function isNullIn(array $row): bool;

    /**
     * Tells whether at least one column backing this position exists in the flat row.
     *
     * @param array<int|string, mixed> $row The flat input row.
     * @return bool True when a backing column is present, false otherwise.
     */
    public function isPresentIn(array $row): bool;
}
