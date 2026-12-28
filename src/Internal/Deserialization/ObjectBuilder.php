<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;

/**
 * Builds the objects of one type from the values of their properties.
 */
interface ObjectBuilder
{
    /**
     * Builds an object from the value of the single property of the type.
     *
     * @param mixed $value The source value of the property.
     * @return object The built instance.
     * @throws UnmappableSource If the value does not fit the property.
     */
    public function fromValue(mixed $value): object;

    /**
     * Builds an object from values keyed by the source key of each property.
     *
     * @param array<int|string, mixed> $source The source values.
     * @return object The built instance.
     * @throws UnexpectedKey If a source key matches no property and unknown keys are rejected.
     * @throws UnmappableSource If a value does not fit its property, or a required key is refused for being absent.
     */
    public function fromEntries(array $source): object;
}
