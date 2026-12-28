<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Door
{
    public function __construct(public ?DoorKey $key)
    {
    }
}
