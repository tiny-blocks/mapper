<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper;

use TinyBlocks\Mapper\Exceptions\RecursiveLayout;
use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnknownSubtype;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;

/**
 * Builds objects from arrays, JSON strings, and iterables.
 */
interface Deserializer
{
    /**
     * Maps the source into an instance of the given type.
     *
     * <p>The source is an array, a JSON string, or any iterable. Resolution order for the type: a registered
     * {@see Mapping}, then {@see ScalarCodec}, then {@see IterableMappable} element mapping, then {@see Factory}, then
     * reflection. An object that is written as a scalar is read back from the list with one element that
     * {@see Serializer::toArray()} returns for it.</p>
     *
     * <p>The class of the object that a mapping or a factory returns is not checked.</p>
     *
     * @template T of object
     * @param class-string<T> $type The target type to build.
     * @param string|iterable<int|string, mixed> $source The source data as a JSON string, an array, or an iterable.
     * @return T The reconstructed instance.
     * @throws UnmappableSource If the source cannot be mapped to the type.
     * @throws UnknownSubtype If a subtype value matches no case and no default.
     * @throws UnexpectedKey If a source key matches no property and the mapper rejects unknown keys.
     * @throws RecursiveLayout If a layout expands a type into itself and the repeated path declares no column.
     */
    public function toObject(string $type, string|iterable $source): object;

    /**
     * Resolves the source into a property-keyed map of built values, without instantiating the type.
     *
     * <p>A property typed as a class is built as in a full read, honoring registered mappings, nested graphs, and the
     * active naming strategy. A scalar keeps the type it has in the source, so the text <code>'90'</code> stays a text
     * for an integer property. It is converted only when PHP would alter it, as a boolean text, a number whose digits a
     * text property would lose, or a value that no type of a union takes as it is. An integer property refuses a number
     * with a fraction.</p>
     *
     * <p>A property is present in the result only when at least one of its backing columns exists in the source. A
     * present column holding <code>null</code> yields the property with a <code>null</code> value. A column that
     * belongs to no property is ignored, even by a mapper that rejects unknown keys.</p>
     *
     * @param class-string $type The type whose property shape drives the resolution.
     * @param array<string, string|JsonColumn> $paths Map of dot-notation graph path to a column name, or to a
     *                                                 {@see JsonColumn} for a column holding a JSON document.
     * @param string|iterable<int|string, mixed> $source The flat source row as a JSON string, an array, or an iterable.
     * @return array<string, mixed> The resolved values keyed by property name.
     * @throws RecursiveLayout If a type expands into itself and the repeated path declares no column.
     * @throws UnmappableSource If a column cannot be mapped to its property.
     * @throws UnknownSubtype If a subtype value matches no case and no default.
     * @throws UnexpectedKey If a nested key matches no property and the mapper rejects unknown keys.
     */
    public function toProperties(string $type, array $paths, string|iterable $source): array;

    /**
     * Maps the source into an instance of the given type, or null when the source is null.
     *
     * @template T of object
     * @param class-string<T> $type The target type to build.
     * @param string|iterable<int|string, mixed>|null $source The source data, or null.
     * @return T|null The reconstructed instance, or null when the source is null.
     * @throws UnmappableSource If a non-null source cannot be mapped to the type.
     * @throws UnknownSubtype If a subtype value matches no case and no default.
     * @throws UnexpectedKey If a source key matches no property and the mapper rejects unknown keys.
     * @throws RecursiveLayout If a layout expands a type into itself and the repeated path declares no column.
     */
    public function toObjectOrNull(string $type, string|iterable|null $source): ?object;
}
