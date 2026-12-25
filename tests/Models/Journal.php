<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use ArrayObject;

final readonly class Journal
{
    public function __construct(public string $title, public ArrayObject $entries = new ArrayObject())
    {
    }
}
