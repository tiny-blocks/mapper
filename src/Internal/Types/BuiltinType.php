<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Types;

use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;

final readonly class BuiltinType implements DeclaredType
{
    public function resolve(mixed $value, ValueReader $reader): mixed
    {
        return $value;
    }

    public function className(): ?string
    {
        return null;
    }

    public function reducesToScalar(string ...$visited): bool
    {
        return true;
    }
}
