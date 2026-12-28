<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use Closure;
use TinyBlocks\Mapper\Exceptions\RecursiveLayout;
use TinyBlocks\Mapper\Internal\Mappings\MappingRegistry;
use TinyBlocks\Mapper\Internal\Metadata\ClassNames;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\NamingStrategy;

use function sprintf;

final readonly class LayoutTree
{
    private LayoutBranches $branches;

    /** @param array<string, LayoutNode> $overrides */
    public function __construct(private NamingStrategy $naming, private MappingRegistry $registry, array $overrides)
    {
        $this->branches = new LayoutBranches(
            tree: $this,
            naming: $naming,
            registry: $registry,
            overrides: $overrides
        );
    }

    /** @param Closure(): ClassNames $classes */
    public function build(LayoutPath $path, string $type, Closure $classes): NestedNode
    {
        $children = [];

        foreach (Descriptors::of(type: $type)->declaredProperties as $name => $property) {
            $children[$name] = new LayoutChild(
                node: $this->branches->branchFor(
                    path: $path->appendingSegment(segment: $name),
                    classes: $classes,
                    property: $property
                ),
                property: $property,
                sourceKey: $this->naming->toSourceKey($name)
            );
        }

        return new NestedNode(...$children);
    }

    /** @param Closure(): ClassNames $classes */
    public function nestedAt(LayoutPath $path, string $type, Closure $classes): LayoutNode
    {
        if ($path->goesThrough(type: $type)) {
            $template = 'Layout path "%s" leads back to %s. Declare a column or a JsonColumn for it.';

            throw new RecursiveLayout(message: sprintf($template, $path->key(), $type));
        }

        $node = $this->build(
            path: $path->appendingType(type: $type),
            type: $type,
            classes: fn(): ClassNames => $classes()->include(class: $type)
                ? $this->registry->classesBuiltInto(type: $type)
                : ClassNames::none()
        );

        return $this->registry->mapsToRow(type: $type) && $classes()->include(class: $type)
            ? new EntriesNode(node: $node)
            : $node;
    }
}
