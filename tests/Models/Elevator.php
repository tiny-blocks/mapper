<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Elevator
{
    public function __construct(public Floor $floor)
    {
    }
}
