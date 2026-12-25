<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final class Rectangle
{
    public string $unit {
        get => 'cm';
    }

    public function __construct(public int $width, public int $height)
    {
    }
}
