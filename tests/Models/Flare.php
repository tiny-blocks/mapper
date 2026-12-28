<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Flare implements Signal
{
    private function __construct(public string $type, public string $color)
    {
    }

    public static function of(string $type, string $color): Flare
    {
        return new Flare(type: strtoupper($type), color: $color);
    }
}
