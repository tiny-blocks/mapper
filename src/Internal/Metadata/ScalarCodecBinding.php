<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use ReflectionMethod;
use TinyBlocks\Mapper\ConfigurableScalar;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\ScalarCodec;

use function abs;
use function array_any;
use function explode;
use function get_debug_type;
use function is_float;
use function is_int;
use function ltrim;
use function sprintf;

final readonly class ScalarCodecBinding
{
    private const int EXACT_FLOAT_LIMIT = (2 ** 53);

    private function __construct(public string $decode, private string $encode, public string $decodeType)
    {
    }

    public static function from(string $type, ScalarCodec $codec): ScalarCodecBinding
    {
        $parameters = new ReflectionMethod(objectOrMethod: $type, method: $codec->decode)->getParameters();

        if ($parameters === []) {
            $template = 'Method %s::%s takes no parameter, so it cannot decode a value.';

            throw new UnmappableSource(message: sprintf($template, $type, $codec->decode));
        }

        return new ScalarCodecBinding(
            decode: $codec->decode,
            encode: $codec->encode,
            decodeType: (string) ($parameters[0]->getType() ?? 'mixed')
        );
    }

    public function write(object $subject, Configuration $configuration): mixed
    {
        return $subject instanceof ConfigurableScalar && $configuration->preservesMicroseconds()
            ? $subject->toScalar($configuration)
            : $subject->{$this->encode}();
    }

    public function accepts(mixed $value): bool
    {
        return array_any(
            explode('|', ltrim($this->decodeType, '?')),
            static fn(string $member): bool => match ($member) {
                'mixed' => true,
                'float' => is_float($value) || (is_int($value) && abs($value) <= self::EXACT_FLOAT_LIMIT),
                default => $member === get_debug_type($value)
            }
        );
    }
}
