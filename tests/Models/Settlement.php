<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Settlement
{
    private function __construct(public Amount $amount)
    {
    }

    public static function of(Amount $amount): Settlement
    {
        return new Settlement(amount: $amount);
    }

    public static function fromRow(array $amount): Settlement
    {
        return new Settlement(
            amount: new Amount(amount: $amount['amount'], currency: Currency::from($amount['currency']))
        );
    }
}
