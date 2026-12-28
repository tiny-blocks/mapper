<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Title
{
    public function __construct(public string $title, public string $language = 'en')
    {
    }
}
