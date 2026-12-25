<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal;

use Throwable;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;

final readonly class Refusal
{
    private function __construct(private string $subject)
    {
    }

    public static function ofType(string $type): Refusal
    {
        $template = 'the source to %s';

        return new Refusal(subject: sprintf($template, $type));
    }

    public static function ofElement(int|string $key, string $type): Refusal
    {
        $template = 'element "%s" of %s';

        return new Refusal(subject: sprintf($template, $key, $type));
    }

    public static function ofProperty(string $name, string $type): Refusal
    {
        $template = 'property "%s" of %s';

        return new Refusal(subject: sprintf($template, $name, $type));
    }

    public static function ofParameter(string $name): Refusal
    {
        $template = 'factory parameter "%s"';

        return new Refusal(subject: sprintf($template, $name));
    }

    public function causedBy(Throwable $failure): UnmappableSource
    {
        $template = 'Cannot map %s: %s';

        return new UnmappableSource(
            message: sprintf($template, $this->subject, $failure->getMessage()),
            previous: $failure
        );
    }
}
