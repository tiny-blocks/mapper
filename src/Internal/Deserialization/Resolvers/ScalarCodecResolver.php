<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization\Resolvers;

use Exception;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\InvalidValues;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Metadata\ScalarCodecBinding;
use TinyBlocks\Mapper\Internal\Refusal;

use function array_find;
use function get_debug_type;
use function is_null;
use function sprintf;

final readonly class ScalarCodecResolver implements TypeResolver
{
    public function __construct(private ClassDescriptor $descriptor, private InvalidValues $invalidValues)
    {
    }

    public function resolve(mixed $value): object
    {
        $type = $this->descriptor->type;
        $received = get_debug_type($value);
        $codec = (array_find(
            $this->descriptor->scalarCodecs,
            static fn(ScalarCodecBinding $codec): bool => $codec->decodeType === $received
        ) ?? array_find(
            $this->descriptor->scalarCodecs,
            static fn(ScalarCodecBinding $codec): bool => $codec->accepts(value: $value)
        ));

        if (is_null($codec)) {
            $template = 'Cannot build %s from value of type %s.';

            throw new UnmappableSource(message: sprintf($template, $type, $received));
        }

        try {
            return $type::{$codec->decode}($value);
        } catch (Exception $failure) {
            throw $this->invalidValues->failureOf(refusal: Refusal::ofType(type: $type), failure: $failure);
        }
    }
}
