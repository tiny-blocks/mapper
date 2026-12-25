<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Newsletter
{
    public function __construct(public Consent $consent)
    {
    }
}
