<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Profession
{
    public function __construct(public int $id, public Alias $held)
    {
    }
}
