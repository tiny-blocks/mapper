<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Types;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Metadata\ValueForm;

/**
 * Type declared by a property or by a factory parameter.
 */
interface DeclaredType
{
    /**
     * Returns the form in which a value of the declared type is written.
     *
     * @return ValueForm The written form.
     */
    public function form(): ValueForm;

    /**
     * Resolves a source value into a value of the declared type.
     *
     * @param mixed $value The source value to resolve.
     * @param ValueReader $reader The reader used to build nested objects.
     * @return mixed The resolved value.
     * @throws UnmappableSource If the source value cannot become a value of the declared type.
     */
    public function resolve(mixed $value, ValueReader $reader): mixed;

    /**
     * Returns the declared class name.
     *
     * @return string|null The class name, or null when the declared type is not a single class.
     */
    public function className(): ?string;

    /**
     * Tells whether a value of the declared type is written as a scalar.
     *
     * @param string ...$visited The types already followed, so that a type leading back to itself ends the search.
     * @return bool True when the declared type ends in a scalar, false otherwise.
     */
    public function reducesToScalar(string ...$visited): bool;
}
