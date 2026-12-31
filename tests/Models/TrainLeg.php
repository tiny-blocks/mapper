<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use JsonSerializable;
use TinyBlocks\Mapper\JsonBehavior;

final readonly class TrainLeg implements JsonSerializable
{
    use JsonBehavior;

    public function __construct(private string $origin, private string $destination)
    {
    }

    public function toJson(): string
    {
        $template = '{"origin":"%s","destination":"%s"}';

        return sprintf($template, $this->origin, $this->destination);
    }
}
