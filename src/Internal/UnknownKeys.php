<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal;

use TinyBlocks\Mapper\Exceptions\UnexpectedKey;

enum UnknownKeys: string
{
    case ACCEPT = 'accept';
    case REJECT = 'reject';

    /** @param array<int|string, string> $keys */
    public function report(array $keys, string $type, array $source): void
    {
        if ($this->areAccepted()) {
            return;
        }

        $unknown = array_key_first(array_diff_key($source, array_flip($keys)));

        if (is_null($unknown)) {
            return;
        }

        $template = 'Unknown source key "%s" while mapping %s.';

        throw new UnexpectedKey(message: sprintf(
            $template,
            new ReceivedValue(value: $unknown)->toString(),
            new TypeName(type: $type)->toString()
        ));
    }

    public function areAccepted(): bool
    {
        return $this === self::ACCEPT;
    }
}
