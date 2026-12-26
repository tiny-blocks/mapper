<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Types;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Metadata\ValueForm;

final readonly class IntegerType implements DeclaredType
{
    public function form(): ValueForm
    {
        return ValueForm::SCALAR;
    }

    public function resolve(mixed $value, ValueReader $reader): mixed
    {
        if (!is_int($value) && is_numeric($value) && fmod((float) $value, 1.0) !== 0.0) {
            $template = 'Number %s is not an integer.';

            throw new UnmappableSource(message: sprintf($template, $value));
        }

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
