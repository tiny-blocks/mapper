<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final class SealedEnvelope extends Envelope
{
    public function __construct(private readonly string $stamp)
    {
        parent::__construct(stamp: $stamp);
    }

    public function innerStamp(): string
    {
        return $this->stamp;
    }
}
