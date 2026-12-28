<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DateTimeImmutable;

final readonly class Launch
{
    public function __construct(public DateTimeImmutable $at)
    {
    }

    public static function of(DateTimeImmutable $at): Launch
    {
        return new Launch(at: $at);
    }
}
