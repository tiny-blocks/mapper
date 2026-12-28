<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

abstract class Document
{
    public function __construct(public private(set) string $number, public private(set) int $pages = 1)
    {
    }
}
