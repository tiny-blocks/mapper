<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use IteratorAggregate;
use TinyBlocks\Mapper\ElementType;
use TinyBlocks\Mapper\IterableMappable;

#[ElementType(MemberId::class)]
final class MemberIds implements IteratorAggregate, IterableMappable
{
    use CollectionBehavior;
}
