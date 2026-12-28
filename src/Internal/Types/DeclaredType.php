<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Types;

use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnknownSubtype;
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
     * @throws UnknownSubtype If a subtype value inside the source matches no case.
     * @throws UnexpectedKey If a key inside the source is unknown and unknown keys are rejected.
     */
    public function resolve(mixed $value, ValueReader $reader): mixed;

    /**
     * Returns the declared class name.
     *
     * @return string|null The class name, or null when the declared type is not a single class.
     */
    public function className(): ?string;

    /**
     * Tells whether no value of the declared type can lead back to an object that holds it.
     *
     * @param string ...$visited The types already followed.
     * @return bool True when the declared type is closed, false when its values can hold any object.
     */
    public function isAcyclic(string ...$visited): bool;

    /**
     * Returns the native types of the source values that need a conversion.
     *
     * <p>The keys are the names that <code>gettype()</code> gives them. A value of another type is kept as it is.</p>
     *
     * @return array<string, true> The native types.
     */
    public function convertedTypes(): array;

    /**
     * Tells whether a value of the declared type is written as a scalar.
     *
     * @param string ...$visited The types already followed, so that a type leading back to itself ends the search.
     * @return bool True when the declared type ends in a scalar, false otherwise.
     */
    public function reducesToScalar(string ...$visited): bool;
}
