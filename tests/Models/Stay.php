<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\Factory;

#[Factory(method: 'of')]
final readonly class Stay
{
    private function __construct(public int $total, public int $nights, public int $nightlyRate)
    {
    }

    public static function of(int $nights, int $nightlyRate = 100): Stay
    {
        return new Stay(total: ($nights * $nightlyRate), nights: $nights, nightlyRate: $nightlyRate);
    }
}
