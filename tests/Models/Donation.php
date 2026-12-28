<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\Factory;

#[Factory(method: 'of')]
final readonly class Donation
{
    public function __construct(public int $cents, public string $donor)
    {
    }

    public static function of(int $cents, string $donor): string
    {
        return $donor;
    }
}
