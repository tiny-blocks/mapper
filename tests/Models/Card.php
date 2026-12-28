<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Card
{
    public function __construct(public int $id, public ?Nickname $alias, public Greeting $greeting)
    {
    }
}
