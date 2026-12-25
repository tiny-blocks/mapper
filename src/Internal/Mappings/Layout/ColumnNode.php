<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Internal\MissingKeys;

final readonly class ColumnNode implements LayoutNode
{
    public function __construct(private string $column)
    {
    }

    public function read(array $row, MissingKeys $missingKeys): mixed
    {
        return ($row[$this->column] ?? null);
    }

    public function write(mixed $value, Context $context): array
    {
        return is_null($value)
            ? $context->nullColumn(column: $this->column)
            : [$this->column => $context->write(value: $value)];
    }

    public function columns(): array
    {
        return [$this->column];
    }

    public function isNullIn(array $row): bool
    {
        return !isset($row[$this->column]);
    }

    public function isPresentIn(array $row): bool
    {
        return array_key_exists($this->column, $row);
    }
}
