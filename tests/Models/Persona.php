<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Persona
{
    public function __construct(public Alias $alias)
    {
    }
}
