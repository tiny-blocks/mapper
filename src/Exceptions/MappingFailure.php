<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Exceptions;

use Throwable;

/**
 * Failure of a mapping caused by the received values, and not by the configuration of the mapper.
 */
interface MappingFailure extends Throwable
{
}
