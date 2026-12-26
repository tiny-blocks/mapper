<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use BackedEnum;
use DateTimeInterface;
use Traversable;
use UnitEnum;

enum Kind: string
{
    case OBJECT = 'object';
    case WRAPPER = 'wrapper';
    case DATE_TIME = 'date_time';
    case PURE_ENUM = 'pure_enum';
    case BACKED_ENUM = 'backed_enum';
    case TRAVERSABLE = 'traversable';
    case SCALAR_CODEC = 'scalar_codec';

    public static function of(string $type): Kind
    {
        return match (true) {
            is_subclass_of($type, BackedEnum::class)    => self::BACKED_ENUM,
            is_subclass_of($type, UnitEnum::class)      => self::PURE_ENUM,
            is_a($type, DateTimeInterface::class, true) => self::DATE_TIME,
            ScalarCodecs::areDeclaredBy(type: $type)    => self::SCALAR_CODEC,
            is_a($type, Traversable::class, true)       => self::TRAVERSABLE,
            default                                     => self::OBJECT
        };
    }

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

    public function casesOf(string $type): array
    {
        return match ($this) {
            self::PURE_ENUM   => array_column($type::cases(), null, 'name'),
            self::BACKED_ENUM => array_column($type::cases(), null, 'value'),
            default           => []
        };
    }

    public function hasScalarForm(): bool
    {
        return match ($this) {
            self::OBJECT, self::TRAVERSABLE => false,
            default                         => true
        };
    }
}
