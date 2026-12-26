<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class TaxiFare extends Fare
{
    public function __construct(public int $cents, public int $distance)
    {
    }
}
