<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Serialization;

use Fiber;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\TypeName;
use WeakMap;

use function sprintf;

final readonly class AncestorsWriter implements ObjectWriter
{
    /** @var WeakMap<object, WeakMap> */
    private WeakMap $ancestors;

    public function __construct(private ObjectWriter $writer)
    {
        $this->ancestors = new WeakMap();
    }

    public function write(object $subject, Configuration $configuration): mixed
    {
        $fiber = (Fiber::getCurrent() ?? $this);
        $ancestors = ($this->ancestors[$fiber] ?? new WeakMap());

        if (isset($ancestors[$subject])) {
            $template = 'Cannot write %s: it contains itself.';

            throw new UnmappableSource(message: sprintf($template, new TypeName(type: $subject::class)->toString()));
        }

        $ancestors[$subject] = $subject;
        $this->ancestors[$fiber] = $ancestors;

        try {
            return $this->writer->write(subject: $subject, configuration: $configuration);
        } finally {
            unset($ancestors[$subject]);
        }
    }
}
