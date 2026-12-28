<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Siren
{
    public function __construct(public Severity $name)
    {
    }

    public static function of(Severity $name): Siren
    {
        return new Siren(name: $name);
    }
}
