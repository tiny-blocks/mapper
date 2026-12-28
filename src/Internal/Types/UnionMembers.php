<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Types;

use function abs;
use function array_intersect;
use function explode;
use function fmod;
use function get_debug_type;
use function in_array;
use function is_float;
use function is_int;
use function is_numeric;
use function is_string;

final readonly class UnionMembers
{
    private const array SCALARS = ['int', 'bool', 'float', 'string'];
    private const int INTEGER_BOUNDARY_EXPONENT = 63;

    private function __construct(private array $scalars)
    {
    }

    public static function of(string $union): UnionMembers
    {
        return new UnionMembers(scalars: array_intersect(self::SCALARS, explode('|', $union)));
    }

    public function keep(mixed $value): bool
    {
        return match (true) {
            $this->areFree(),
            !is_float($value) && !is_string($value),
            $this->include(scalar: get_debug_type($value)) => true,
            !is_numeric($value)                            => false,
            is_int(+$value)                                => $this->include(scalar: 'int')
                || $this->include(scalar: 'float'),
            default                                        => $this->include(scalar: 'float')
                || ($this->include(scalar: 'int')
                    && fmod((float) $value, 1.0) === 0.0
                    && abs((float) $value) < 2 ** self::INTEGER_BOUNDARY_EXPONENT)
        };
    }

    public function areFree(): bool
    {
        return $this->scalars === [];
    }

    public function include(string $scalar): bool
    {
        return in_array($scalar, $this->scalars, true);
    }
}
