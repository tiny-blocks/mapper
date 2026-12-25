<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Consent
{
    public function __construct(public bool $granted)
    {
    }
}
