<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Types;

use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Metadata\ValueForm;

use function is_finite;
use function is_float;
use function sprintf;

final readonly class TextType implements DeclaredType
{
    private const int SHORTEST_EXACT = -1;
    private const array CONVERTED_TYPES = ['double' => true];

    public function form(): ValueForm
    {
        return ValueForm::SCALAR;
    }

    public function resolve(mixed $value, ValueReader $reader): mixed
    {
        if (!is_float($value) || !is_finite($value) || (float) (string) $value === $value) {
            return $value;
        }

        $template = '%.*H';

        return sprintf($template, self::SHORTEST_EXACT, $value);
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
