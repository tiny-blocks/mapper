<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Roster
{
    public function __construct(public string $name, public Shift $shift)
    {
    }
}
