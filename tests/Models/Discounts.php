<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use ArrayIterator;
use IteratorAggregate;
use TinyBlocks\Mapper\Factory;

#[Factory(method: 'from')]
final readonly class Discounts implements IteratorAggregate
{
    private array $discounts;

    private function __construct(Discount ...$discounts)
    {
        $this->discounts = $discounts;
    }

    public static function from(Discount ...$discounts): Discounts
    {
        return new Discounts(...$discounts);
    }

    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->discounts);
    }
}
