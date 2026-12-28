<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DateTimeInterface;

final readonly class Appointment
{
    public function __construct(public string $title, public DateTimeInterface $startAt)
    {
    }
}
