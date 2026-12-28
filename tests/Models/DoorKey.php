<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\Factory;

#[Factory('opening')]
final readonly class DoorKey
{
    private function __construct(public string $code)
    {
    }

    public static function opening(Door $door): DoorKey
    {
        return new DoorKey(code: $door::class);
    }
}
