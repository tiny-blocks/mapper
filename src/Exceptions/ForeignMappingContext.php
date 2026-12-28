<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Exceptions;

use LogicException;

/**
 * Raised when a built-in mapping is called with a context that no mapper supplied.
 */
final class ForeignMappingContext extends LogicException
{
}
