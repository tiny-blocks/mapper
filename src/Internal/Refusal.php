<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal;

use Throwable;
use TinyBlocks\Mapper\Exceptions\MappingFailure;
use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnknownSubtype;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;

final readonly class Refusal
{
    private const int FOREIGN_REASON_LIMIT = 500;

    private function __construct(private string $subject)
    {
    }

    public static function ofType(string $type): Refusal
    {
        $template = 'the source to %s';

        return new Refusal(subject: sprintf($template, new TypeName(type: $type)->toString()));
    }

    public static function ofElement(int|string $key, string $type): Refusal
    {
        $template = 'element "%s" of %s';
        $element = new ReceivedValue(value: $key)->toString();

        return new Refusal(subject: sprintf($template, $element, new TypeName(type: $type)->toString()));
    }

    public static function ofProperty(string $name, string $type): Refusal
    {
        $template = 'property "%s" of %s';

        return new Refusal(subject: sprintf($template, $name, new TypeName(type: $type)->toString()));
    }

    public static function ofParameter(string $name): Refusal
    {
        $template = 'factory parameter "%s"';

        return new Refusal(subject: sprintf($template, $name));
    }

    public function causedBy(Throwable $failure): MappingFailure
    {
        $reason = match (true) {
            $failure->getMessage() === ''      => new TypeName(type: $failure::class)->toString(),
            $failure instanceof MappingFailure => $failure->getMessage(),
            default                            => new Excerpt(
                text: $failure->getMessage(),
                limit: self::FOREIGN_REASON_LIMIT
            )->toString()
        };
        $template = 'Cannot map %s: %s';
        $message = sprintf($template, $this->subject, $reason);

        return match (true) {
            $failure instanceof UnexpectedKey  => new UnexpectedKey(message: $message, previous: $failure),
            $failure instanceof UnknownSubtype => new UnknownSubtype(message: $message, previous: $failure),
            default                            => new UnmappableSource(message: $message, previous: $failure)
        };
    }

    public function ofUnrelated(object $instance): UnmappableSource
    {
        $template = 'Cannot map %s: it gave %s, which is not of that type.';

        return new UnmappableSource(
            message: sprintf($template, $this->subject, new TypeName(type: $instance::class)->toString())
        );
    }
}
