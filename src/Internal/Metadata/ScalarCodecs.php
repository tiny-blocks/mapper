<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use ReflectionAttribute;
use ReflectionClass;
use TinyBlocks\Mapper\ScalarCodec;

use function array_map;
use function is_null;

final class ScalarCodecs
{
    private function __construct()
    {
    }

    /** @return list<ScalarCodecBinding> */
    public static function declaredBy(?ReflectionClass $reflection): array
    {
        if (is_null($reflection)) {
            return [];
        }

        return array_map(
            static fn(ReflectionAttribute $attribute): ScalarCodecBinding => ScalarCodecBinding::from(
                type: $reflection->name,
                codec: $attribute->newInstance()
            ),
            $reflection->getAttributes(ScalarCodec::class)
        );
    }
}
