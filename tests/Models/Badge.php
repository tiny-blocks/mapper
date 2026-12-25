<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

readonly class Badge
{
    final private function __construct(public string $label)
    {
    }

    public static function of(string $label): static
    {
        return new static(label: strtoupper($label));
    }
}
