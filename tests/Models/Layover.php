<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Layover
{
    public function __construct(public string $city, public Boarding $boarding)
    {
    }
}
