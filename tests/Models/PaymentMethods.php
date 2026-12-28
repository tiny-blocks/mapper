<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use IteratorAggregate;
use TinyBlocks\Mapper\ElementType;
use TinyBlocks\Mapper\IterableMappable;

#[ElementType(PaymentMethod::class)]
final class PaymentMethods implements IteratorAggregate, IterableMappable
{
    use CollectionBehavior;
}
