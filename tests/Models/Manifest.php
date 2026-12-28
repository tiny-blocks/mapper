<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Manifest
{
    private function __construct(public string $data, public int $weight)
    {
    }

    public static function of(string $data): Manifest
    {
        return new Manifest(data: $data, weight: 0);
    }

    public static function fromAny(array|string $data): Manifest
    {
        return Manifest::fromRow(data: (array) $data);
    }

    public static function fromRow(array $data): Manifest
    {
        return new Manifest(data: $data['data'], weight: $data['weight']);
    }

    public static function fromMixed(mixed $data): Manifest
    {
        return Manifest::fromRow(data: (array) $data);
    }

    public static function fromIterable(iterable $data): Manifest
    {
        return Manifest::fromRow(data: [...$data]);
    }
}
