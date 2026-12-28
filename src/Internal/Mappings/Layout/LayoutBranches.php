<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use Closure;
use TinyBlocks\Mapper\Internal\Mappings\MappingRegistry;
use TinyBlocks\Mapper\Internal\Metadata\ClassNames;
use TinyBlocks\Mapper\Internal\Metadata\DeclaredProperty;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\NamingStrategy;

use function is_null;

final readonly class LayoutBranches
{
    /** @param array<string, LayoutNode> $overrides */
    public function __construct(
        private LayoutTree $tree,
        private NamingStrategy $naming,
        private MappingRegistry $registry,
        private array $overrides
    ) {
    }

    /** @param Closure(): ClassNames $classes */
    public function branchFor(LayoutPath $path, Closure $classes, DeclaredProperty $property): LayoutNode
    {
        $class = $property->type->className();
        $override = ($this->overrides[$path->key()] ?? null);
        $isNested = !is_null($class)
            && Descriptors::of(type: $class)->isDecomposable()
            && !$this->registry->mapsToScalar(type: $class);

        return match (true) {
            !is_null($override) => $override,
            $isNested           => $this->tree->nestedAt(path: $path, type: $class, classes: $classes),
            default             => new ColumnNode(column: $this->naming->derivedColumn($path->segments))
        };
    }
}
