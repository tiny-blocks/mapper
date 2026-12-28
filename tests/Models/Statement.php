<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use IteratorAggregate;
use TinyBlocks\Mapper\ElementType;
use TinyBlocks\Mapper\IterableMappable;

#[ElementType(Currencies::class)]
final class Statement implements IteratorAggregate, IterableMappable
{
    use CollectionBehavior;
}
