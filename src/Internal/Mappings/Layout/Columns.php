<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use function array_key_exists;
use function array_map;
use function array_merge;
use function array_values;

final readonly class Columns
{
    /** @param array<int|string, string> $names */
    private function __construct(public array $names)
    {
    }

    public static function named(string ...$names): Columns
    {
        return new Columns(names: $names);
    }

    public static function joining(Columns ...$groups): Columns
    {
        return new Columns(names: array_merge(
            ...array_values(array_map(static fn(Columns $group): array => $group->names, $groups))
        ));
    }

    public function areNullIn(array $row): bool
    {
        foreach ($this->names as $name) {
            if (isset($row[$name])) {
                return false;
            }
        }

        return true;
    }

    public function arePresentIn(array $row): bool
    {
        foreach ($this->names as $name) {
            if (array_key_exists($name, $row)) {
                return true;
            }
        }

        return false;
    }
}
