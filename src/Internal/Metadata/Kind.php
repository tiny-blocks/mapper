<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use BackedEnum;
use BcMath\Number;
use DateTimeInterface;
use DateTimeZone;
use Traversable;
use UnitEnum;
use Uri\Rfc3986\Uri;
use Uri\WhatWg\Url;

use function array_any;
use function array_column;
use function enum_exists;
use function is_a;
use function is_null;
use function is_subclass_of;

enum Kind: string
{
    case NUMBER = 'number';
    case OBJECT = 'object';
    case WRAPPER = 'wrapper';
    case DATE_TIME = 'date_time';
    case PURE_ENUM = 'pure_enum';
    case BACKED_ENUM = 'backed_enum';
    case NATIVE_TEXT = 'native_text';
    case TRAVERSABLE = 'traversable';
    case SCALAR_CODEC = 'scalar_codec';

    /** @param list<ScalarCodecBinding> $scalarCodecs */
    public static function of(string $type, array $scalarCodecs): Kind
    {
        return match (true) {
            is_subclass_of($type, BackedEnum::class)    => self::BACKED_ENUM,
            is_subclass_of($type, UnitEnum::class)      => self::PURE_ENUM,
            is_a($type, DateTimeInterface::class, true) => self::DATE_TIME,
            $scalarCodecs !== []                        => self::SCALAR_CODEC,
            is_a($type, Traversable::class, true)       => self::TRAVERSABLE,
            is_a($type, Number::class, true)            => self::NUMBER,
            is_a($type, DateTimeZone::class, true),
            is_a($type, Uri::class, true),
            is_a($type, Url::class, true)               => self::NATIVE_TEXT,
            default                                     => self::OBJECT
        };
    }

    /** @param list<ScalarCodecBinding> $scalarCodecs */
    public function formOf(?string $factory, ?DeclaredProperty $property, array $scalarCodecs): ValueForm
    {
        $isBuiltFromElements = !is_null($factory) && !is_null($property);
        $isDecodedFromArray = array_any(
            $scalarCodecs,
            static fn(ScalarCodecBinding $binding): bool => $binding->decodeType === 'array'
        );

        return match (true) {
            $this === self::WRAPPER                             => $property->form(),
            $this === self::TRAVERSABLE && $isBuiltFromElements => ValueForm::ARRAY,
            $this === self::TRAVERSABLE                         => ValueForm::ELEMENTS,
            $isDecodedFromArray                                 => ValueForm::ARRAY,
            default                                             => ValueForm::SCALAR
        };
    }

    public function isLeaf(): bool
    {
        return match ($this) {
            self::DATE_TIME, self::NATIVE_TEXT => true,
            default                            => false
        };
    }

    public function casesOf(string $type): array
    {
        return array_column(
            enum_exists($type) ? $type::cases() : [],
            null,
            $this === self::PURE_ENUM ? 'name' : 'value'
        );
    }

    public function isNumber(): bool
    {
        return $this === self::NUMBER;
    }

    public function isObject(): bool
    {
        return $this === self::OBJECT;
    }

    public function collapses(): bool
    {
        return match ($this) {
            self::NUMBER, self::OBJECT, self::NATIVE_TEXT, self::TRAVERSABLE => false,
            default                                                          => true
        };
    }

    public function isWrapper(): bool
    {
        return $this === self::WRAPPER;
    }

    public function isNativeText(): bool
    {
        return $this === self::NATIVE_TEXT;
    }

    public function opensScalars(): bool
    {
        return match ($this) {
            self::OBJECT, self::WRAPPER, self::TRAVERSABLE => true,
            default                                        => false
        };
    }

    public function hasScalarForm(): bool
    {
        return match ($this) {
            self::OBJECT, self::TRAVERSABLE => false,
            default                         => true
        };
    }

    public function isScalarCodec(): bool
    {
        return $this === self::SCALAR_CODEC;
    }

    public function refusesArrays(): bool
    {
        return match ($this) {
            self::DATE_TIME, self::PURE_ENUM, self::BACKED_ENUM => true,
            default                                             => false
        };
    }
}
