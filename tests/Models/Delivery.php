<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Delivery
{
    public function __construct(
        public Pin $pin,
        public string $code,
        public Nickname $nickname,
        public Playlist $playlist,
        public Recipient $recipient
    ) {
    }
}
