<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\Factory;

#[Factory(method: 'of')]
final readonly class Riddle
{
    private function __construct(public ?Solution $solution)
    {
    }

    public static function of(?Solution $solution, int $points = 0): Riddle
    {
        return new Riddle(solution: $solution);
    }
}
