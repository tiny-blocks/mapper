<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Types;

use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Metadata\ValueForm;

use function in_array;

final readonly class BuiltinType implements DeclaredType
{
    public function __construct(private ValueForm $form, private string $name)
    {
    }

    public function form(): ValueForm
    {
        return $this->form;
    }

    public function resolve(mixed $value, ValueReader $reader): mixed
    {
        return $value;
    }

    public function className(): ?string
    {
        return null;
    }

    public function isAcyclic(string ...$visited): bool
    {
        return !in_array($this->name, ['array', 'mixed', 'object', 'iterable'], true);
    }

    public function convertedTypes(): array
    {
        return [];
    }

    public function reducesToScalar(string ...$visited): bool
    {
        return true;
    }
}
