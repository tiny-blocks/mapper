<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

class Plan
{
    public function __construct(public string $period = 'monthly')
    {
    }
}
