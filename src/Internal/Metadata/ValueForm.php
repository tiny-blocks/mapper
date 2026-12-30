<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\KeyPolicy;

use function array_all;
use function array_is_list;
use function count;
use function is_array;
use function sprintf;

enum ValueForm: string
{
    case OPEN = 'open';
    case ARRAY = 'array';
    case SCALAR = 'scalar';
    case COMPUTED = 'computed';
    case ELEMENTS = 'elements';
    case ARRAY_OR_NULL = 'array_or_null';

    public static function of(?ReflectionType $type): ValueForm
    {
        if ($type instanceof ReflectionNamedType) {
            return match ($type->getName()) {
                'mixed'             => self::OPEN,
                'array', 'iterable' => $type->allowsNull() ? self::ARRAY_OR_NULL : self::ARRAY,
                default             => self::SCALAR
            };
        }

        $isScalar = $type instanceof ReflectionUnionType && array_all(
            $type->getTypes(),
            static fn(ReflectionType $member): bool => ValueForm::of(type: $member)->isScalar()
        );

        return $isScalar ? self::SCALAR : self::OPEN;
    }

    public static function encloses(array $source): bool
    {
        return count($source) === 1 && array_is_list($source) && !is_array($source[0]);
    }

    public function open(string $type, array $source): mixed
    {
        $template = 'Cannot map a list with one value to %s: its property accepts both the value and the list.';
        $isNull = $source === [null];

        return match (true) {
            !ValueForm::encloses(source: $source)    => $source,
            $this === self::OPEN,
            $isNull && $this === self::ARRAY_OR_NULL => throw new UnmappableSource(message: sprintf($template, $type)),
            $this === self::SCALAR                   => ($source[0] ?? $source),
            default                                  => $source
        };
    }

    public function isOpen(): bool
    {
        return $this === self::OPEN;
    }

    public function orNull(): ValueForm
    {
        return $this === self::ARRAY ? self::ARRAY_OR_NULL : $this;
    }

    public function enclose(string $key, string $type, array $source, KeyPolicy $keyPolicy): array
    {
        $template = 'Cannot build %s from its elements: it is not an IterableMappable and declares no Factory.';

        return match ($this) {
            self::COMPUTED      => $source,
            self::ELEMENTS      => throw new UnmappableSource(message: sprintf($template, $type)),
            self::SCALAR        => $source === [null] ? [$key => null] : $source,
            self::OPEN,
            self::ARRAY,
            self::ARRAY_OR_NULL => array_is_list($source) || $keyPolicy->isLenient() ? [$key => $source] : $source
        };
    }

    public function isScalar(): bool
    {
        return $this === self::SCALAR;
    }
}
