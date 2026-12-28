<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Landmark
{
    public function __construct(public int $id, public Point $held)
    {
    }
}
