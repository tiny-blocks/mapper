<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Expedition
{
    public function __construct(public int $number, public Journey $journey)
    {
    }
}
