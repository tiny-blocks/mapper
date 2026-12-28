<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Types;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Metadata\ValueForm;
use TinyBlocks\Mapper\Internal\ReceivedValue;

use function fmod;
use function is_int;
use function is_numeric;
use function sprintf;

final readonly class IntegerType implements DeclaredType
{
    private const array CONVERTED_TYPES = ['double' => true, 'string' => true];

    public function form(): ValueForm
    {
        return ValueForm::SCALAR;
    }

    public function resolve(mixed $value, ValueReader $reader): mixed
    {
        if (!is_int($value) && is_numeric($value) && fmod((float) $value, 1.0) !== 0.0) {
            $template = 'Number %s is not an integer.';

            throw new UnmappableSource(message: sprintf($template, new ReceivedValue(value: $value)->toString()));
        }

        return $value;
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
