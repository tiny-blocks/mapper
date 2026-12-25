<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization\Resolvers;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;

final readonly class WrapperResolver
{
    public function __construct(private ValueReader $reader)
    {
    }

    public function resolve(mixed $value, ClassDescriptor $descriptor): object
    {
        $single = $descriptor->singleProperty;

        if (!is_scalar($value) || is_null($single) || $single->isComputed()) {
            $template = 'Cannot resolve %s from value of type %s.';

            throw new UnmappableSource(message: sprintf($template, $descriptor->type, get_debug_type($value)));
        }

        $instance = $descriptor->newInstance();
        $single->assign(value: $value, reader: $this->reader, instance: $instance);

        return $instance;
    }
}
