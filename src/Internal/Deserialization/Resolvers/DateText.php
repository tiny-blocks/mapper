<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization\Resolvers;

use DateTimeInterface;
use Exception;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\ReceivedValue;

use function array_first;
use function date_get_last_errors;
use function get_debug_type;
use function in_array;
use function is_int;
use function is_string;
use function preg_match;
use function sprintf;

final readonly class DateText
{
    private const string DATED = '/^(?:@|\d{4}-\d{2}-\d{2})/';
    private const string ROLLED_OVER = 'The parsed date was invalid';

    private function __construct(private string $type, private string $value)
    {
    }

    public static function from(string $type, mixed $value): DateText
    {
        if (is_int($value)) {
            $template = '@%d';

            return new DateText(type: $type, value: sprintf($template, $value));
        }

        if (!is_string($value)) {
            $template = 'Cannot build %s from value of type %s.';

            throw new UnmappableSource(message: sprintf($template, $type, get_debug_type($value)));
        }

        return new DateText(
            type: $type,
            value: preg_match(self::DATED, $value) === 1
                ? $value
                : new InformalDate(type: $type, value: $value)->toString()
        );
    }

    public function dateAs(string $class): DateTimeInterface
    {
        try {
            $date = new $class(datetime: $this->value);
            $isReal = !in_array(self::ROLLED_OVER, (date_get_last_errors()['warnings'] ?? []), true);
            $reason = 'the date does not exist';
        } catch (Exception) {
            $isReal = false;
            $reason = array_first((date_get_last_errors()['errors'] ?? []));
        }

        if (!$isReal) {
            $value = new ReceivedValue(value: $this->value)->toString();
            $template = 'Cannot build %s from "%s": %s.';

            throw new UnmappableSource(message: sprintf($template, $this->type, $value, $reason));
        }

        return $date;
    }
}
