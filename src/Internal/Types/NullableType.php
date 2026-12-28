<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Types;

use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Metadata\ValueForm;

use function is_null;

final readonly class NullableType implements DeclaredType
{
    public function __construct(private DeclaredType $type)
    {
    }

    public function form(): ValueForm
    {
        return $this->type->form()->orNull();
    }

    public function resolve(mixed $value, ValueReader $reader): mixed
    {
        return is_null($value) ? null : $this->type->resolve(value: $value, reader: $reader);
    }

    public function className(): ?string
    {
        return $this->type->className();
    }

    public function isAcyclic(string ...$visited): bool
    {
        return $this->type->isAcyclic(...$visited);
    }

    public function convertedTypes(): array
    {
        return $this->type->convertedTypes();
    }

    public function reducesToScalar(string ...$visited): bool
    {
        return $this->type->reducesToScalar(...$visited);
    }
}
