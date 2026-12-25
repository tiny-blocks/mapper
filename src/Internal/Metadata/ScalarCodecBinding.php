<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use ReflectionMethod;
use TinyBlocks\Mapper\ScalarCodec;

final readonly class ScalarCodecBinding
{
    private function __construct(public string $decode, public string $encode, public string $decodeType)
    {
    }

    public static function from(string $type, ScalarCodec $codec): ScalarCodecBinding
    {
        $decodeType = (string) new ReflectionMethod(objectOrMethod: $type, method: $codec->decode)
            ->getParameters()[0]->getType();

        return new ScalarCodecBinding(decode: $codec->decode, encode: $codec->encode, decodeType: $decodeType);
    }
}
