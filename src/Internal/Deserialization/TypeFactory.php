<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\KeyPolicy;
use TinyBlocks\Mapper\Internal\Source;

use function array_column;
use function array_filter;
use function array_key_exists;
use function get_debug_type;
use function in_array;
use function is_array;
use function is_null;
use function sprintf;

final readonly class TypeFactory
{
    /** @var array<int|string, string> */
    private array $knownKeys;

    /**
     * @param list<FactoryParameter> $parameters
     * @param array<string, string> $propertyKeys
     */
    public function __construct(
        private FactoryCall $call,
        private ?SoleParameter $sole,
        private ValueReader $reader,
        private KeyPolicy $keyPolicy,
        private array $parameters,
        private array $propertyKeys
    ) {
        $this->knownKeys = [...$propertyKeys, ...array_column($parameters, 'key')];
    }

    public function fromKey(string $key, array $entries): object
    {
        if ($this->parameters === []) {
            $template = 'Factory "%s" has no parameter to receive the source key "%s".';

            throw new UnmappableSource(message: sprintf($template, $this->call->factory->name, $key));
        }

        $parameter = $this->parameters[0];
        $arguments = array_key_exists($key, $entries)
            ? $parameter->spread(value: $entries[$key], reader: $this->reader)
            : [$parameter->defaultFor(key: $key)];
        $this->keyPolicy->unknownKeys->report(
            keys: in_array($key, $this->propertyKeys, true) ? $this->propertyKeys : $this->knownKeys,
            type: $this->call->type,
            source: $entries
        );

        return $this->call->with(arguments: $arguments);
    }

    public function entriesIn(mixed $source): ?array
    {
        if (is_array($source) || !is_null($this->sole)) {
            return is_array($source) ? $source : null;
        }

        try {
            return Source::normalize(source: $source);
        } catch (UnmappableSource $failure) {
            $template = 'Factory with multiple parameters requires an array source, got %s.';

            throw new UnmappableSource(
                message: sprintf($template, get_debug_type($source)),
                previous: $failure
            );
        }
    }

    public function fromNames(array $entries): object
    {
        $arguments = [];

        foreach ($this->parameters as $parameter) {
            $arguments[$parameter->name] = array_key_exists($parameter->key, $entries)
                ? $parameter->resolve(value: $entries[$parameter->key], reader: $this->reader)
                : $parameter->defaultFor(key: $parameter->key);
        }

        $this->keyPolicy->unknownKeys->report(keys: $this->knownKeys, type: $this->call->type, source: $entries);

        return $this->call->with(arguments: $arguments);
    }

    public function fromSource(mixed $source): object
    {
        $entries = $this->entriesIn(source: $source);

        if (is_null($this->sole)) {
            return $this->fromNames(entries: $entries);
        }

        $key = is_null($entries) ? null : $this->sole->keyIn(entries: $entries);

        return is_null($key)
            ? $this->call->with(arguments: $this->sole->argumentsFrom(reader: $this->reader, source: $source))
            : $this->fromKey(key: $key, entries: $entries);
    }

    public function opensLists(): bool
    {
        return !is_null($this->sole) && $this->sole->opensLists();
    }

    public function fromEntries(array $entries): object
    {
        if (is_null($this->sole)) {
            return $this->fromNames(entries: $entries);
        }

        return is_null($this->sole->propertyKey)
            ? $this->call->with(arguments: [$this->parameters[0]->resolve(value: $entries, reader: $this->reader)])
            : $this->fromKey(key: $this->sole->propertyKey, entries: $entries);
    }

    public function defaultedKeys(): array
    {
        return array_column(
            array_filter(
                $this->parameters,
                static fn(FactoryParameter $parameter): bool => $parameter->hasDefault()
            ),
            'key'
        );
    }
}
