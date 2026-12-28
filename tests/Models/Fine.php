<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Fine
{
    private function __construct(public Amount $amount, public string $reason)
    {
    }

    public static function of(Amount $amount): Fine
    {
        return new Fine(amount: $amount, reason: 'none');
    }
}
