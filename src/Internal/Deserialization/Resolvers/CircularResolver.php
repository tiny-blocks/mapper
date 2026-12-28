<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization\Resolvers;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\TypeName;

use function get_debug_type;
use function is_scalar;
use function sprintf;

final readonly class CircularResolver implements TypeResolver
{
    public function __construct(private string $type, private TypeResolver $resolver)
    {
    }

    public function resolve(mixed $value): object
    {
        if (is_scalar($value)) {
            $template = 'Cannot resolve %s from value of type %s.';

            throw new UnmappableSource(message: sprintf(
                $template,
                new TypeName(type: $this->type)->toString(),
                get_debug_type($value)
            ));
        }

        return $this->resolver->resolve(value: $value);
    }
}
