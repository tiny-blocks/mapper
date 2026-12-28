<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Enrollment
{
    public function __construct(public Coded $tier, public string $member)
    {
    }
}
