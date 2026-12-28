<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use function implode;
use function in_array;

final readonly class LayoutPath
{
    /**
     * @param list<string> $types
     * @param list<string> $segments
     */
    private function __construct(private array $types, public array $segments)
    {
    }

    public static function startingAt(string $type): LayoutPath
    {
        return new LayoutPath(types: [$type], segments: []);
    }

    public function key(): string
    {
        return implode('.', $this->segments);
    }

    public function goesThrough(string $type): bool
    {
        return in_array($type, $this->types, true);
    }

    public function appendingType(string $type): LayoutPath
    {
        return new LayoutPath(types: [...$this->types, $type], segments: $this->segments);
    }

    public function appendingSegment(string $segment): LayoutPath
    {
        return new LayoutPath(types: $this->types, segments: [...$this->segments, $segment]);
    }
}
