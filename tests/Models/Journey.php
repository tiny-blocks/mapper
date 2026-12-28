<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Journey implements Outing
{
    public function __construct(public string $name, public Point $point)
    {
    }

    public static function of(string $name, Point $point): Journey
    {
        return new Journey(name: $name, point: $point);
    }

    public static function fromRow(array $row): Journey
    {
        return new Journey(name: $row['name'], point: new Point(...(array) $row['point']));
    }

    public static function fromParts(string $name, array $point): Journey
    {
        return new Journey(name: $name, point: new Point(...$point));
    }

    public static function fromCoordinates(string $name, Coordinates $point): Journey
    {
        return new Journey(
            name: $name,
            point: new Point(latitude: $point->latitude, longitude: $point->longitude)
        );
    }
}
