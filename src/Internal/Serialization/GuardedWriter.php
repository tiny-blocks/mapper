<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Serialization;

use TinyBlocks\Mapper\Configuration;

final class GuardedWriter implements ObjectWriter
{
    private const int UNTRACKED_DEPTH = 32;

    private int $depth = 0;

    private ?AncestorsWriter $ancestors = null;

    public function __construct(private readonly ObjectWriter $writer)
    {
    }

    public function write(object $subject, Configuration $configuration): mixed
    {
        $writer = $this->depth < self::UNTRACKED_DEPTH
            ? $this->writer
            : $this->ancestors ??= new AncestorsWriter(writer: $this->writer);
        $this->depth++;

        try {
            return $writer->write(subject: $subject, configuration: $configuration);
        } finally {
            $this->depth--;
        }
    }
}
