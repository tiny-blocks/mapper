<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Trail
{
    public function __construct(public iterable $stops)
    {
    }
}
