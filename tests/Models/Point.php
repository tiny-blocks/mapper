<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Point
{
    public function __construct(public int $latitude, public int $longitude)
    {
    }

    public static function of(int $latitude, int $longitude): Point
    {
        return new Point(latitude: $latitude, longitude: $longitude);
    }
}
