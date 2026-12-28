<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

class Bicycle implements Rideable
{
    public function __construct(public int $gears)
    {
    }
}
