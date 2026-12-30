<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\Types\DeclaredType;

use function array_is_list;
use function is_null;

enum ArrayReading: string
{
    case NAMED = 'named';
    case WHOLE = 'whole';
    case ENCLOSED = 'enclosed';

    public static function of(DeclaredType $type, Engine $engine): ArrayReading
    {
        $class = $type->className();
        $isOpened = is_null($class)
            ? $type->form()->isScalar()
            : $engine->registry()->opensLists(type: $class, engine: $engine);

        return match (true) {
            $isOpened                                         => self::ENCLOSED,
            is_null($class),
            !is_null($engine->registry()->find(type: $class)) => self::WHOLE,
            default                                           => Descriptors::of(type: $class)->arrayReading()
        };
    }

    public function opens(): bool
    {
        return $this === self::ENCLOSED;
    }

    public function isWhole(): bool
    {
        return $this === self::WHOLE;
    }

    public function spreads(array $source): bool
    {
        return $this !== self::WHOLE && array_is_list($source);
    }
}
