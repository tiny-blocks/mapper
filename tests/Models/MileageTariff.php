<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class MileageTariff extends Tariff
{
    public function __construct(public int $cents, public int $distance)
    {
    }

    public static function of(int $cents, int $distance): MileageTariff
    {
        return new MileageTariff(cents: max($cents, 1), distance: $distance);
    }
}
