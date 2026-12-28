<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal;

use Exception;
use ReflectionException;
use Throwable;
use TinyBlocks\Mapper\Exceptions\ForeignMappingContext;
use TinyBlocks\Mapper\Exceptions\MappingFailure;
use TinyBlocks\Mapper\Exceptions\RecursiveLayout;

enum InvalidValues: string
{
    case REJECT = 'reject';
    case FORWARD = 'forward';

    public function failureOf(Exception $failure, Refusal $refusal): Throwable
    {
        $isOfMapper = $failure instanceof MappingFailure
            || $failure instanceof RecursiveLayout
            || $failure instanceof ReflectionException
            || $failure instanceof ForeignMappingContext;

        return $isOfMapper || $this->areForwarded() ? $failure : $refusal->causedBy(failure: $failure);
    }

    public function areForwarded(): bool
    {
        return $this === self::FORWARD;
    }
}
