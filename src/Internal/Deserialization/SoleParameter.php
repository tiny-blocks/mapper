<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\Mappings\SubtypeMapping;
use TinyBlocks\Mapper\Internal\Metadata\ArrayReading;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\Internal\Metadata\SourceKeys;
use TinyBlocks\Mapper\Internal\Metadata\ValueForm;
use TinyBlocks\Mapper\Mapping;

use function array_combine;
use function array_find;
use function array_key_exists;
use function in_array;
use function is_array;
use function is_null;

final readonly class SoleParameter
{
    /** @param array<int, string> $readableKeys */
    private function __construct(
        private ?Mapping $rule,
        private ArrayReading $reading,
        private FactoryParameter $parameter,
        public ?string $propertyKey,
        private array $readableKeys
    ) {
    }

    public static function of(
        ClassDescriptor $owner,
        Engine $engine,
        FactoryParameter $parameter,
        SourceKeys $sourceKeys
    ): SoleParameter {
        $type = $parameter->type;
        $class = $type->className();
        $reading = ArrayReading::of(type: $type, engine: $engine);
        $propertyKeys = $sourceKeys->of(descriptor: $owner);
        $properties = array_combine($propertyKeys, $owner->declaredProperties);
        $onlyKey = is_null($owner->singleProperty) ? $parameter->key : $propertyKeys[$owner->singleProperty->name];
        $candidates = [$parameter->key, $onlyKey];
        $readableKeys = match (true) {
            !is_null($class)                    => $sourceKeys->unclaimedBy(
                keys: $candidates,
                descriptor: Descriptors::of(type: $class)
            ),
            $type->form() === ValueForm::SCALAR => $candidates,
            default                             => []
        };
        $match = new PropertyMatch(type: $type, owner: $owner, reading: $reading);

        return new SoleParameter(
            rule: is_null($class) ? null : $engine->registry()->find(type: $class),
            reading: $reading,
            parameter: $parameter,
            propertyKey: array_find(
                $candidates,
                static fn(string $key): bool => array_key_exists($key, $properties)
                    && (in_array($key, $readableKeys, true) || $match->holds(property: $properties[$key]))
            ),
            readableKeys: $readableKeys
        );
    }

    public function keyIn(array $entries): ?string
    {
        $isDocument = $this->rule instanceof SubtypeMapping && !is_null($this->rule->caseIn(entries: $entries));

        return $isDocument ? null : array_find(
            $this->readableKeys,
            static fn(string $key): bool => array_key_exists($key, $entries)
        );
    }

    public function opensLists(): bool
    {
        return $this->reading->opens();
    }

    public function argumentsFrom(ValueReader $reader, mixed $source): array
    {
        $isSpread = is_array($source) && $this->parameter->isVariadic() && $this->reading->spreads(source: $source);

        return $isSpread
            ? $this->parameter->spread(value: $source, reader: $reader)
            : [$this->parameter->resolve(value: $source, reader: $reader)];
    }
}
