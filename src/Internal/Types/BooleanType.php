<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Types;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Metadata\ValueForm;
use TinyBlocks\Mapper\Internal\ReceivedValue;

use function filter_var;
use function is_null;
use function is_string;
use function sprintf;

final readonly class BooleanType implements DeclaredType
{
    private const array CONVERTED_TYPES = ['string' => true];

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

            throw new UnmappableSource(message: sprintf($template, new ReceivedValue(value: $value)->toString()));
        }

        return $boolean;
    }

    public function className(): ?string
    {
        return null;
    }

    public function isAcyclic(string ...$visited): bool
    {
        return true;
    }

    public function convertedTypes(): array
    {
        return self::CONVERTED_TYPES;
    }

    public function reducesToScalar(string ...$visited): bool
    {
        return true;
    }
}
