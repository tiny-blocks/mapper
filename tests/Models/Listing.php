<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use AllowDynamicProperties;
use TinyBlocks\Mapper\Transient;

#[AllowDynamicProperties]
class Listing
{
    #[Transient]
    public string $token = 'secret';

    private int $views = 0;

    public function __construct(public string $sku)
    {
    }

    public function mark(string $name, string $value): void
    {
        $this->{$name} = $value;
    }

    public function views(): int
    {
        return $this->views;
    }
}
