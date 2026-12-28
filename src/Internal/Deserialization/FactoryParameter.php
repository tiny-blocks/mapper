<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use ReflectionParameter;
use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnknownSubtype;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Refusal;
use TinyBlocks\Mapper\Internal\Source;
use TinyBlocks\Mapper\Internal\Types\DeclaredType;
use TinyBlocks\Mapper\Internal\Types\DeclaredTypes;
use TinyBlocks\Mapper\NamingStrategy;
use Traversable;

use function array_is_list;
use function array_map;
use function get_debug_type;
use function is_array;
use function is_null;
use function sprintf;

final readonly class FactoryParameter
{
    private function __construct(
        public string $key,
        public string $name,
        public DeclaredType $type,
        private ReflectionParameter $parameter
    ) {
    }

    public static function of(NamingStrategy $naming, ReflectionParameter $parameter): FactoryParameter
    {
        return new FactoryParameter(
            key: $naming->toSourceKey($parameter->getName()),
            name: $parameter->getName(),
            type: DeclaredTypes::of(type: $parameter->getType(), owner: $parameter->getDeclaringClass()->getName()),
            parameter: $parameter
        );
    }

    public function spread(mixed $value, ValueReader $reader): array
    {
        if (!$this->isVariadic()) {
            return [$this->resolve(value: $value, reader: $reader)];
        }

        $elements = match (true) {
            is_array($value)              => $value,
            $value instanceof Traversable => Source::entriesOf(elements: $value),
            default                       => null
        };

        if (is_null($elements) || !array_is_list($elements)) {
            $template = 'Factory parameter "%s" is variadic and requires a list, got %s.';

            throw new UnmappableSource(message: sprintf($template, $this->name, get_debug_type($value)));
        }

        return array_map(
            fn(mixed $element): mixed => $this->resolve(value: $element, reader: $reader),
            $elements
        );
    }

    public function resolve(mixed $value, ValueReader $reader): mixed
    {
        try {
            return $this->type->resolve(value: $value, reader: $reader);
        } catch (UnexpectedKey | UnknownSubtype | UnmappableSource $failure) {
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

    public function hasDefault(): bool
    {
        return $this->parameter->isDefaultValueAvailable();
    }

    public function isVariadic(): bool
    {
        return $this->parameter->isVariadic();
    }
}
