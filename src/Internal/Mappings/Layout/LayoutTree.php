<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use TinyBlocks\Mapper\Internal\Mappings\MappingRegistry;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\NamingStrategy;

final readonly class LayoutTree
{
    private LayoutBranches $branches;

    public function __construct(private NamingStrategy $naming, MappingRegistry $registry, array $overrides)
    {
        $this->branches = new LayoutBranches(
            tree: $this,
            naming: $naming,
            registry: $registry,
            overrides: $overrides
        );
    }

    public function build(LayoutPath $path, string $type): NestedNode
    {
        $children = [];

        foreach (Descriptors::of(type: $type)->declaredProperties as $name => $property) {
            $children[$name] = new LayoutChild(
                node: $this->branches->branchFor(path: $path->appendingSegment(segment: $name), property: $property),
                property: $property,
                sourceKey: $this->naming->toSourceKey(propertyName: $name)
            );
        }

        return new NestedNode(...$children);
    }
}
