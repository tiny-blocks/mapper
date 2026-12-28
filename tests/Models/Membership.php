<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Membership
{
    public function __construct(public Coded $tier)
    {
    }
}
