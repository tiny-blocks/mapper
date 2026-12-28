<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Cruise
{
    public function __construct(public string $ship, public Voyages $voyages)
    {
    }
}
