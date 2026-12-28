<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DomainException;

final readonly class FlatTariff extends Tariff
{
    public function __construct(public int $cents)
    {
    }

    public static function of(int $cents): FlatTariff
    {
        return $cents > 0
            ? new FlatTariff(cents: $cents)
            : throw new DomainException(message: 'A tariff must be positive.');
    }
}
