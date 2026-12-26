<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Types;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Metadata\ValueForm;

final readonly class BooleanType implements DeclaredType
{
    public function form(): ValueForm
    {
        return ValueForm::SCALAR;
    }

    public function resolve(mixed $value, ValueReader $reader): mixed
    {
        if (!is_string($value)) {
            return $value;
        }

        $boolean = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

        if (is_null($boolean)) {
            $template = 'Text "%s" is not a boolean.';

            throw new UnmappableSource(message: sprintf($template, $value));
        }

        return $boolean;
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
