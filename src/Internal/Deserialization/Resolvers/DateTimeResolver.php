<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization\Resolvers;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use Exception;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;

final readonly class DateTimeResolver
{
    private const string ROLLED_OVER = 'The parsed date was invalid';

    public function resolve(mixed $value, ClassDescriptor $descriptor): DateTimeInterface
    {
        $class = $descriptor->type;
        $text = DateText::from(type: $class, value: $value)->value;
        $concrete = $class === DateTime::class ? DateTime::class : DateTimeImmutable::class;

        try {
            $date = new $concrete(datetime: $text);
        } catch (Exception $failure) {
            $template = 'Cannot build %s from "%s": %s.';

            throw new UnmappableSource(
                message: sprintf($template, $class, $text, $failure->getMessage()),
                previous: $failure
            );
        }

        if (in_array(self::ROLLED_OVER, ($concrete::getLastErrors()['warnings'] ?? []), true)) {
            $template = 'Cannot build %s from "%s": the date does not exist.';

            throw new UnmappableSource(message: sprintf($template, $class, $text));
        }

        return $date;
    }
}
