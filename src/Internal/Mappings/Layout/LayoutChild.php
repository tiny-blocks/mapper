<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use TinyBlocks\Mapper\Internal\Metadata\DeclaredProperty;
use TinyBlocks\Mapper\Internal\MissingKeys;

use function implode;

final readonly class LayoutChild
{
    public Columns $columns;

    public function __construct(public LayoutNode $node, public DeclaredProperty $property, public string $sourceKey)
    {
        $this->columns = $node->columns();
    }

    public function read(array $row, MissingKeys $missingKeys): mixed
    {
        $isAbsent = !$this->columns->arePresentIn(row: $row);

        if ($isAbsent && $this->property->isOptional()) {
            return $this->property->defaultValue();
        }

        if ($isAbsent) {
            $missingKeys->report(key: implode(', ', $this->columns->names), type: $this->property->declaringType());
        }

        return $this->property->isNullable() && $this->columns->areNullIn(row: $row)
            ? null
            : $this->node->read(row: $row, missingKeys: $missingKeys);
    }

    public function isUnsetIn(array $row): bool
    {
        return !$this->property->isOptional() && !$this->columns->arePresentIn(row: $row);
    }

    public function isLeftOutOf(array $row): bool
    {
        return $this->property->isWriteOnly() && !$this->columns->arePresentIn(row: $row);
    }
}
