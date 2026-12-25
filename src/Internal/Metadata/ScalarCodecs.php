<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use ReflectionAttribute;
use ReflectionClass;
use TinyBlocks\Mapper\ScalarCodec;

final class ScalarCodecs
{
    private function __construct()
    {
    }

    public static function bindingsOf(string $type): array
    {
        if (!class_exists($type)) {
            return [];
        }

        return array_map(
            static fn(ReflectionAttribute $attribute): ScalarCodecBinding => ScalarCodecBinding::from(
                type: $type,
                codec: $attribute->newInstance()
            ),
            new ReflectionClass(objectOrClass: $type)->getAttributes(ScalarCodec::class)
        );
    }

    public static function areDeclaredBy(string $type): bool
    {
        return ScalarCodecs::bindingsOf(type: $type) !== [];
    }
}
