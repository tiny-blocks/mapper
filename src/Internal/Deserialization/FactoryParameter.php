<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use ReflectionParameter;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Refusal;
use TinyBlocks\Mapper\Internal\Types\DeclaredType;
use TinyBlocks\Mapper\Internal\Types\DeclaredTypes;

final readonly class FactoryParameter
{
    private function __construct(
        public string $name,
        private DeclaredType $type,
        private ReflectionParameter $parameter
    ) {
    }

    public static function of(ReflectionParameter $parameter): FactoryParameter
    {
        return new FactoryParameter(
            name: $parameter->getName(),
            type: DeclaredTypes::of(type: $parameter->getType()),
            parameter: $parameter
        );
    }

    public function resolve(mixed $value, ValueReader $reader): mixed
    {
        try {
            return $this->type->resolve(value: $value, reader: $reader);
        } catch (UnmappableSource $failure) {
            throw Refusal::ofParameter(name: $this->name)->causedBy(failure: $failure);
        }
    }

    public function defaultFor(string $key): mixed
    {
        if ($this->parameter->isDefaultValueAvailable()) {
            return $this->parameter->getDefaultValue();
        }

        $template = 'Factory parameter "%s" has no source key "%s".';

        throw new UnmappableSource(message: sprintf($template, $this->name, $key));
    }
}
