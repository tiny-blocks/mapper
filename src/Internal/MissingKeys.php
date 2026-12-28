<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;

enum MissingKeys: string
{
    case ACCEPT = 'accept';
    case REJECT = 'reject';

    public function report(string $key, string $type): void
    {
        if ($this === self::ACCEPT) {
            return;
        }

        $template = 'Missing source key "%s" while mapping %s.';

        throw new UnmappableSource(message: sprintf($template, $key, new TypeName(type: $type)->toString()));
    }
}
