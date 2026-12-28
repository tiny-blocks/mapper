<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Serialization;

use DateObjectError;
use TinyBlocks\Mapper\Configuration;
use Uri\Rfc3986\Uri;
use Uri\WhatWg\Url;

use function call_user_func;

final readonly class NativeTextWriter implements ObjectWriter
{
    public function write(object $subject, Configuration $configuration): array|string
    {
        $method = match (true) {
            $subject instanceof Uri => 'toRawString',
            $subject instanceof Url => 'toAsciiString',
            default                 => 'getName'
        };

        try {
            return call_user_func([$subject, $method]);
        } catch (DateObjectError) {
            return [];
        }
    }
}
