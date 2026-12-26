<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DomainException;
use TinyBlocks\Mapper\Factory;

#[Factory(method: 'ofPercent')]
final readonly class Discount
{
    private function __construct(public int $value)
    {
    }

    public static function ofPercent(int $percent): Discount
    {
        return $percent <= 100
            ? new Discount(value: $percent)
            : throw new DomainException(message: 'A discount cannot exceed the price.');
    }
}
