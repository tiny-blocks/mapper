<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Flight
{
    public function __construct(public Takeoff $takeoff)
    {
    }

    public static function of(Takeoff $takeoff): Flight
    {
        return new Flight(takeoff: $takeoff);
    }
}
