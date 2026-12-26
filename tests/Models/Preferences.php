<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Preferences
{
    public function __construct(public array $values = ['all'])
    {
    }
}
