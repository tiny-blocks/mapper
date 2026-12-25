<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Folder
{
    public function __construct(public ?Folder $parent)
    {
    }
}
