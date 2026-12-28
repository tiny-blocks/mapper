<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final class Tandem extends Bicycle
{
    public function __construct(int $gears, public int $seats)
    {
        parent::__construct(gears: $gears);
    }
}
