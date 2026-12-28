<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings;

use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Mapping;

/**
 * Mapping that also applies to a class picked by a subtype field.
 */
interface CaseMapping extends Mapping
{
    /**
     * Builds an instance from the values of its properties, keyed by their source keys.
     *
     * @param string $type The class to build.
     * @param Context $context The engine's internal context.
     * @param array<int|string, mixed> $entries The values, without the subtype field.
     * @return object The built instance.
     * @throws UnexpectedKey If a key matches no property and unknown keys are rejected.
     * @throws UnmappableSource If the values do not fit the class.
     */
    public function readCase(string $type, Context $context, array $entries): object;

    /**
     * Returns the entries that the source holds for the class.
     *
     * @param string $type The class to build.
     * @param mixed $source The source value for the class.
     * @param Context $context The engine's internal context.
     * @return array<int|string, mixed>|null The entries, or null when the source is itself the value to read.
     * @throws UnmappableSource If the class needs entries and the source holds none.
     */
    public function entriesIn(string $type, mixed $source, Context $context): ?array;
}
