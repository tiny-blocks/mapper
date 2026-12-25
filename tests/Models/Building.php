<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Building
{
    public function __construct(public Elevator $elevator, public Newsletter $newsletter)
    {
    }
}
