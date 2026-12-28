<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Till
{
    private function __construct(public string $name, public PaymentMethod $accepted)
    {
    }

    public static function of(string $name, PaymentMethod $accepted): Till
    {
        return new Till(name: $name, accepted: $accepted);
    }
}
