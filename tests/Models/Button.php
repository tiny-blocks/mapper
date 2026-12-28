<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Button
{
    public function __construct(public int $id, public Hook $held)
    {
    }
}
