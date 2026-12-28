<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

class Kiosk
{
    public string $city = '';

    private int $visits = 0;

    public function visits(): int
    {
        return $this->visits;
    }
}
