<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization\Resolvers;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;

final readonly class DateText
{
    private function __construct(public string $value)
    {
    }

    public static function from(string $type, mixed $value): DateText
    {
        if (!is_int($value) && !is_string($value)) {
            $template = 'Cannot build %s from value of type %s.';

            throw new UnmappableSource(message: sprintf($template, $type, get_debug_type($value)));
        }

        $template = '@%d';
        $text = is_int($value) ? sprintf($template, $value) : $value;

        if (trim($text) === '') {
            $template = 'Cannot build %s from an empty string.';

            throw new UnmappableSource(message: sprintf($template, $type));
        }

        return new DateText(value: $text);
    }
}
