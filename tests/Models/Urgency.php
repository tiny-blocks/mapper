<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Urgency
{
    public function __construct(public Priority $value)
    {
    }

    public static function of(Priority $value): Urgency
    {
        return new Urgency(value: $value);
    }
}
