<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\Factory;

#[Factory(method: 'of')]
abstract readonly class Fare
{
    public static function of(int $cents, int $distance): Fare
    {
        return new TaxiFare(cents: $cents, distance: $distance);
    }
}
