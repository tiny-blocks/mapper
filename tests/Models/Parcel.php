<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Parcel
{
    public function __construct(public int $id, public ?Address $address)
    {
    }
}
