<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Toll
{
    private function __construct(public string $road, public int $amount, public Currency $currency)
    {
    }

    public static function of(Amount $amount): Toll
    {
        return new Toll(road: 'none', amount: $amount->amount, currency: $amount->currency);
    }
}
