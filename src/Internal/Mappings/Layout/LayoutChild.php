<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use TinyBlocks\Mapper\Internal\Metadata\DeclaredProperty;
use TinyBlocks\Mapper\Internal\MissingKeys;

final readonly class LayoutChild
{
    public function __construct(public LayoutNode $node, public DeclaredProperty $property, public string $sourceKey)
    {
    }

    public function read(array $row, MissingKeys $missingKeys): mixed
    {
        $isAbsent = !$this->node->isPresentIn(row: $row);

        if ($isAbsent && $this->property->isOptional()) {
            return $this->property->defaultValue();
        }

        if ($isAbsent) {
            $missingKeys->report(key: implode(', ', $this->node->columns()), type: $this->property->declaringType());
        }

        return $this->property->isNullable() && $this->node->isNullIn(row: $row)
            ? null
            : $this->node->read(row: $row, missingKeys: $missingKeys);
    }
}
