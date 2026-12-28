<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Program
{
    public function __construct(public string $title, public Excursion $excursion)
    {
    }
}
