<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use TinyBlocks\Mapper\Exceptions\RecursiveLayout;
use TinyBlocks\Mapper\Internal\Mappings\MappingRegistry;
use TinyBlocks\Mapper\Internal\Metadata\DeclaredProperty;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\NamingStrategy;

final readonly class LayoutBranches
{
    public function __construct(
        private LayoutTree $tree,
        private NamingStrategy $naming,
        private MappingRegistry $registry,
        private array $overrides
    ) {
    }

    public function branchFor(LayoutPath $path, DeclaredProperty $property): LayoutNode
    {
        $class = $property->type->className();
        $override = ($this->overrides[$path->key()] ?? null);
        $isNested = !is_null($class)
            && Descriptors::of(type: $class)->isDecomposable()
            && !$this->registry->mapsToScalar(type: $class);

        if (!is_null($override) || !$isNested) {
            return ($override ?? new ColumnNode(column: $this->naming->derivedColumn(segments: $path->segments)));
        }

        if ($path->goesThrough(type: $class)) {
            $template = 'Layout path "%s" leads back to %s. Declare a column or a JsonColumn for it.';

            throw new RecursiveLayout(message: sprintf($template, $path->key(), $class));
        }

        return $this->tree->build(path: $path->appendingType(type: $class), type: $class);
    }
}
