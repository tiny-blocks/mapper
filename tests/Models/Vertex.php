<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\Transient;

final class Vertex
{
    public string $name {
        get => self::visit();
    }

    public ?Vertex $next = null;

    public array $edges = [];

    #[Transient]
    public int $visits = 0;

    public mixed $payload = null;

    public static function chain(Vertex $end, int $length): Vertex
    {
        $first = $end;

        for ($position = 1; $position < $length; $position++) {
            $vertex = new Vertex();
            $vertex->next = $first;
            $first = $vertex;
        }

        return $first;
    }

    public function visit(): string
    {
        $this->visits++;

        return 'vertex';
    }
}
