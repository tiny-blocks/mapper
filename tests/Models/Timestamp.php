<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DateTimeImmutable;
use DateTimeInterface;
use DomainException;
use TinyBlocks\Mapper\ConfigurableScalar;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\ScalarCodec;

#[ScalarCodec(decode: 'fromText', encode: 'toText')]
final readonly class Timestamp implements ConfigurableScalar
{
    private function __construct(private DateTimeImmutable $moment)
    {
    }

    public static function fromText(string $text): Timestamp
    {
        return str_contains($text, 'T')
            ? new Timestamp(moment: new DateTimeImmutable($text))
            : throw new DomainException(message: 'A timestamp must have a time.');
    }

    public function toText(): string
    {
        return $this->moment->format(DateTimeInterface::ATOM);
    }

    public function isBefore(Timestamp $other): bool
    {
        return $this->moment < $other->moment;
    }

    public function toScalar(Configuration $configuration): string
    {
        return $configuration->formatDate(date: $this->moment);
    }
}
