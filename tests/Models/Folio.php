<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Folio
{
    public function __construct(public string $title, public Labels $labels)
    {
    }
}
