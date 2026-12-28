<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Anchor
{
    public function __construct(public Chain $chain, public int $weight)
    {
    }
}
