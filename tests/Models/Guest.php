<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Guest
{
    public function __construct(public string $name, public array $tags, public Amenities $amenities)
    {
    }
}
