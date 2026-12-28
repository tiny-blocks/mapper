<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Itinerary
{
    private function __construct(public string $origin, public string $target)
    {
    }

    public static function fromRow(array $row): Itinerary
    {
        return new Itinerary(origin: $row['origin'], target: $row['target']);
    }
}
