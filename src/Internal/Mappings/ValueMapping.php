<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings;

use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Mapping;

/**
 * Mapping that may read an object from one value.
 */
interface ValueMapping extends Mapping
{
    /**
     * Tells whether a list that holds only the value is opened before it is read.
     *
     * @param string $type The type to build.
     * @param Engine $engine The engine that reads it.
     * @return bool True when the value never is a list itself, false otherwise.
     */
    public function opensLists(string $type, Engine $engine): bool;
}
