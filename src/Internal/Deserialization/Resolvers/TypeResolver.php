<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization\Resolvers;

use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnknownSubtype;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;

/**
 * Resolves the source values of one type.
 */
interface TypeResolver
{
    /**
     * Resolves a source value into an instance of the type.
     *
     * @param mixed $value The source value, which is not null and not an instance of the type.
     * @return object The resolved instance.
     * @throws UnexpectedKey If a key inside the source is unknown and unknown keys are rejected.
     * @throws UnknownSubtype If a subtype value inside the source matches no case.
     * @throws UnmappableSource If the source value cannot become an instance of the type.
     */
    public function resolve(mixed $value): object;
}
