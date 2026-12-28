<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal;

final readonly class Excerpt
{
    private const string DELETE = "\x7F";
    private const string PRINTABLE = '/^\P{Cc}*$/Du';
    private const string ESCAPED_DELETE = '\u007f';
    private const string LAST_CHARACTER = '/[\xC0-\xFF][\x80-\xBF]*$/D';

    public function __construct(private string $text, private int $limit)
    {
    }

    public function toString(): string
    {
        $size = strlen($this->text);
        $isWhole = $size <= $this->limit;
        $excerpt = $isWhole
            ? $this->text
            : preg_replace(self::LAST_CHARACTER, '', substr($this->text, 0, $this->limit));

        if (preg_match(self::PRINTABLE, $excerpt) !== 1) {
            $escaped = json_encode($excerpt, (JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES));
            $excerpt = str_replace(self::DELETE, self::ESCAPED_DELETE, substr($escaped, 1, -1));
        }

        $template = '%s... (%d bytes)';

        return $isWhole ? $excerpt : sprintf($template, $excerpt, $size);
    }
}
