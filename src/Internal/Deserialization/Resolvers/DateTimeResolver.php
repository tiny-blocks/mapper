<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization\Resolvers;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;

use function is_a;

final readonly class DateTimeResolver implements TypeResolver
{
    public function __construct(private ClassDescriptor $descriptor)
    {
    }

    public function resolve(mixed $value): DateTimeInterface
    {
        $type = $this->descriptor->type;
        $base = is_a($type, DateTime::class, true) ? DateTime::class : DateTimeImmutable::class;
        $date = DateText::from(type: $type, value: $value)->dateAs(class: $base);

        return $date instanceof $type || $this->descriptor->isAbstract() ? $date : $type::createFromInterface($date);
    }
}
