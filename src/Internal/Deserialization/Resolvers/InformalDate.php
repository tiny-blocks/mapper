<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization\Resolvers;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\ReceivedValue;

use function array_all;
use function date_parse;
use function preg_match;
use function sprintf;
use function trim;

final readonly class InformalDate
{
    private const string NOW = '/\bnow\b/i';
    private const string TIMESTAMP = '/^\d{9,10}$/D';

    public function __construct(private string $type, private string $value)
    {
    }

    public function toString(): string
    {
        if (preg_match(self::TIMESTAMP, $this->value) === 1) {
            $template = '@%s';

            return sprintf($template, $this->value);
        }

        if (trim($this->value) === '') {
            $template = 'Cannot build %s from an empty string.';

            throw new UnmappableSource(message: sprintf($template, $this->type));
        }

        $parts = date_parse($this->value);
        $moments = [
            $parts['hour'],
            $parts['year'],
            $parts['month'],
            ($parts['relative'] ?? false),
            preg_match(self::NOW, $this->value) === 1
        ];

        if (array_all($moments, static fn(mixed $moment): bool => $moment === false)) {
            $value = new ReceivedValue(value: $this->value)->toString();
            $template = 'Cannot build %s from "%s": it has no date and no time.';

            throw new UnmappableSource(message: sprintf($template, $this->type, $value));
        }

        return $this->value;
    }
}
