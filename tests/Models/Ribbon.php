<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Ribbon
{
    private function __construct(public int|string $size, public string $color)
    {
    }

    public static function of(int|string $size, string $color): Ribbon
    {
        return new Ribbon(size: $size, color: $color);
    }
}
