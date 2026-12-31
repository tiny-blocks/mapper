<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use Closure;
use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Internal\Metadata\ClassNames;
use WeakMap;

use function array_key_exists;

final readonly class LayoutTrees
{
    private WeakMap $trees;

    public function __construct(private Closure $classes, private array $overrides)
    {
        $this->trees = new WeakMap();
    }

    public function treeFor(Context $context): NestedNode
    {
        $type = $context->targetType();
        $registry = $context->registry();
        $cached = ($this->trees[$registry] ?? []);

        if (!array_key_exists($type, $cached)) {
            $cached[$type] = new LayoutTree(
                naming: $context->naming(),
                registry: $registry,
                overrides: $this->overrides
            )->build(
                path: LayoutPath::startingAt(type: $type),
                type: $type,
                classes: fn(): ClassNames => ($this->classes)($type)
            );
            $this->trees[$registry] = $cached;
        }

        return $cached[$type];
    }
}
