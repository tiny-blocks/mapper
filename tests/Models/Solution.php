<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Solution
{
    public function __construct(public ?Riddle $riddle)
    {
    }
}
