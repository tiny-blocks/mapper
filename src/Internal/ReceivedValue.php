<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal;

final readonly class ReceivedValue
{
    private const int LIMIT = 100;

    public function __construct(private mixed $value)
    {
    }

    public function toString(): string
    {
        $text = is_scalar($this->value) ? (string) $this->value : get_debug_type($this->value);

        return new Excerpt(text: $text, limit: self::LIMIT)->toString();
    }
}
