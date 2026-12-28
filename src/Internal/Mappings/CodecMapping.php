<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings;

use Closure;
use ReflectionFunction;
use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\Metadata\ValueForm;
use TinyBlocks\Mapper\MappingContext;

final readonly class CodecMapping implements ValueMapping
{
    public function __construct(private Closure $decode, private Closure $encode)
    {
    }

    public function read(mixed $source, MappingContext $context): object
    {
        return ($this->decode)($source);
    }

    public function write(object $subject, MappingContext $context): mixed
    {
        return ($this->encode)($subject);
    }

    public function opensLists(string $type, Engine $engine): bool
    {
        $parameter = array_first(new ReflectionFunction($this->decode)->getParameters());

        return ValueForm::of(type: $parameter?->getType()) === ValueForm::SCALAR;
    }
}
