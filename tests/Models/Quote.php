<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Quote
{
    public function __construct(public string $code, public FlatTariff $tariff)
    {
    }
}
