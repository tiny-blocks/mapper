<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization\Resolvers;

use DateTimeImmutable;
use Throwable;
use TinyBlocks\Mapper\Internal\Engine;

final readonly class MappedDateResolver implements TypeResolver
{
    public function __construct(private DateTimeResolver $dates, private Engine $engine)
    {
    }

    public function resolve(mixed $value): object
    {
        try {
            return $this->engine->readNested(type: DateTimeImmutable::class, source: $value);
        } catch (Throwable) {
            return $this->dates->resolve(value: $value);
        }
    }
}
