<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;

/**
 * Builds an object from the values of its properties.
 */
interface ObjectBuilder
{
    /**
     * Builds the object from the value of its single property.
     *
     * @param mixed $value The source value of the property.
     * @param ClassDescriptor $descriptor The descriptor of a type with a single property.
     * @return object The built instance.
     * @throws UnmappableSource If the value does not fit the property.
     */
    public function fromValue(mixed $value, ClassDescriptor $descriptor): object;

    /**
     * Builds the object from values keyed by the source key of each property.
     *
     * @param array<int|string, mixed> $source The source values.
     * @param ClassDescriptor $descriptor The descriptor of the type to build.
     * @return object The built instance.
     * @throws UnexpectedKey If a source key matches no property and unknown keys are rejected.
     * @throws UnmappableSource If a value does not fit its property, or a required key is refused for being absent.
     */
    public function fromEntries(array $source, ClassDescriptor $descriptor): object;
}
