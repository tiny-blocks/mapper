<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\Factory;

#[Factory(method: 'of')]
final readonly class Excursion
{
    private function __construct(public string $name, public Point $point)
    {
    }

    public static function of(string $name, array $point): Excursion
    {
        return new Excursion(name: $name, point: new Point(...$point));
    }

    public static function starting(string $name, Point $point): Excursion
    {
        return new Excursion(name: $name, point: $point);
    }
}
