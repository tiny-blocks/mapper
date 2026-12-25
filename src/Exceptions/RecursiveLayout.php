<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Exceptions;

use LogicException;

/**
 * Raised when a layout expands a property into columns of a type that leads back to itself.
 */
final class RecursiveLayout extends LogicException
{
}
