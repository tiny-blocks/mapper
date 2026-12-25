<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DateTimeImmutable;
use IteratorAggregate;
use TinyBlocks\Mapper\ElementType;
use TinyBlocks\Mapper\IterableMappable;

#[ElementType(DateTimeImmutable::class)]
final class Holidays implements IteratorAggregate, IterableMappable
{
    use CollectionBehavior;
}
