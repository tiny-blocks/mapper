<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization\Resolvers;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Deserialization\ObjectBuilder;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Source;
use TinyBlocks\Mapper\Internal\TypeName;

use function get_debug_type;
use function is_array;
use function is_iterable;
use function sprintf;

final readonly class ObjectResolver implements TypeResolver
{
    public function __construct(private ObjectBuilder $builder, private ClassDescriptor $descriptor)
    {
    }

    public function resolve(mixed $value): object
    {
        if (is_iterable($value)) {
            return $this->builder->fromEntries(
                source: is_array($value) ? $value : Source::entriesOf(elements: $value)
            );
        }

        if (!$this->descriptor->acceptsScalar(value: $value)) {
            $template = 'Cannot resolve %s from value of type %s.';

            throw new UnmappableSource(message: sprintf(
                $template,
                new TypeName(type: $this->descriptor->type)->toString(),
                get_debug_type($value)
            ));
        }

        return $this->builder->fromValue(value: $value);
    }
}
