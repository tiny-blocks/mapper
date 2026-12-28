<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use Traversable;

final class Source
{
    private function __construct()
    {
    }

    public static function entriesOf(Traversable $elements): array
    {
        $pages = [];
        $entries = [];

        foreach ($elements as $key => $element) {
            if (is_int($key) && array_key_exists($key, $entries)) {
                $pages[] = $entries;
                $entries = [];
            }

            $entries[$key] = $element;
        }

        return $pages === [] ? $entries : array_merge(...$pages, ...[$entries]);
    }

    public static function normalize(mixed $source): array
    {
        $entries = is_string($source) ? Json::decode(payload: $source) : $source;

        if (is_iterable($entries)) {
            return is_array($entries) ? $entries : Source::entriesOf(elements: $entries);
        }

        $template = is_string($source)
            ? 'Decoded JSON is not an array, got %s.'
            : 'Source is neither a JSON string nor an iterable, got %s.';

        throw new UnmappableSource(message: sprintf($template, get_debug_type($entries)));
    }
}
