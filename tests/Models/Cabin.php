<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Cabin
{
    public function __construct(public string $name, public ?Lodger $lodger, public ?Stowaway $stowaway)
    {
    }
}
