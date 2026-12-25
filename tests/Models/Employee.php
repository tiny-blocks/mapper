<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Employee
{
    public function __construct(public string $name, public ?Employee $manager)
    {
    }
}
