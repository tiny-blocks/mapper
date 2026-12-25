<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;

final class Source
{
    private function __construct()
    {
    }

    public static function normalize(mixed $source): array
    {
        $entries = is_string($source) ? Json::decode(payload: $source) : $source;

        if (is_iterable($entries)) {
            return is_array($entries) ? $entries : iterator_to_array($entries);
        }

        $template = is_string($source)
            ? 'Decoded JSON is not an array, got %s.'
            : 'Source is neither a JSON string nor an iterable, got %s.';

        throw new UnmappableSource(message: sprintf($template, get_debug_type($entries)));
    }
}
