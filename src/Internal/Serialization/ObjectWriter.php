<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Serialization;

use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;

/**
 * Writes the objects of one class.
 */
interface ObjectWriter
{
    /**
     * Returns the portable form of an object of the class.
     *
     * @param object $subject The object to write.
     * @param Configuration $configuration The output options.
     * @return mixed The portable form.
     * @throws UnmappableSource If the object cannot be written.
     */
    public function write(object $subject, Configuration $configuration): mixed;
}
