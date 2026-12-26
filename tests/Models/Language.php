<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Language
{
    public function __construct(public string $code = 'en')
    {
    }
}
