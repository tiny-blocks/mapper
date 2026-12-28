<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Gauge
{
    public function __construct(public int $id, public Reading $held)
    {
    }
}
