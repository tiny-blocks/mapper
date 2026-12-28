<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Pin
{
    public function __construct(public Point $point)
    {
    }

    public static function of(Point $point): Pin
    {
        return new Pin(point: $point);
    }
}
