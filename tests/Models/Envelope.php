<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

class Envelope
{
    public function __construct(private readonly string $stamp)
    {
    }

    public function outerStamp(): string
    {
        return $this->stamp;
    }
}
