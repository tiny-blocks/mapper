<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Zoning
{
    private function __construct(public Tariff $type)
    {
    }

    public static function of(Tariff $type): Zoning
    {
        return new Zoning(type: $type);
    }
}
