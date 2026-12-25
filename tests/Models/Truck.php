<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final class Truck extends Vehicle
{
    public function __construct(public int $axles, string $plate)
    {
        parent::__construct(plate: $plate);
    }
}
