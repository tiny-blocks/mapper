<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Test\TinyBlocks\Mapper\Models\Amount;
use Test\TinyBlocks\Mapper\Models\CalendarEvent;
use Test\TinyBlocks\Mapper\Models\Shift;
use Test\TinyBlocks\Mapper\Models\SpecializedTag;
use Test\TinyBlocks\Mapper\Models\Tag;
use TinyBlocks\Mapper\Identity;
use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Internal\Deserialization\FactoryBuilder;
use TinyBlocks\Mapper\Internal\Deserialization\FactoryInvoker;
use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\KeyPolicy;
use TinyBlocks\Mapper\Internal\Mappings\Layout\LayoutTrees;
use TinyBlocks\Mapper\Internal\Mappings\MappingRegistry;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\Internal\Metadata\SourceKeys;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\NamingStrategy;
use TinyBlocks\Mapper\SnakeCase;

final class MemoizationTest extends TestCase
{
    public function testFindWhenMappingsAreEmptyThenTheMissIsNotMemoized(): void
    {
        /** @Given a registry built without any mappings */
        $registry = new MappingRegistry(mappings: []);

        /** @And a reader for its memoized lookups */
        $resolved = new ReflectionProperty(class: MappingRegistry::class, property: 'resolved');

        /** @When a lookup misses */
        $found = $registry->find(type: Tag::class);

        /** @Then no mapping is returned */
        self::assertNull($found);

        /** @And the miss is not memoized */
        self::assertEmpty($resolved->getValue($registry));
    }

    public function testCreateWhenInvokedTwiceThenBothShareTheIdentityEngine(): void
    {
        /** @Given a reader for the engine backing the Mapper facade */
        $engineProperty = new ReflectionProperty(class: Mapper::class, property: 'engine');

        /** @When invoked twice */
        $first = $engineProperty->getValue(Mapper::create());
        $second = $engineProperty->getValue(Mapper::create());

        /** @Then both invocations expose the shared identity engine */
        self::assertSame(Engine::identity(), $first);

        /** @And the second invocation exposes that same instance */
        self::assertSame(Engine::identity(), $second);
    }

    public function testSourceKeysWhenInvokedTwiceThenTheNamingIsAppliedOnce(): void
    {
        /** @Given a naming strategy that numbers every key it translates */
        $naming = new class () implements NamingStrategy {
            private int $translated = 0;

            public function toSourceKey(string $propertyName): string
            {
                $template = '%s_%d';

                return sprintf($template, $propertyName, ++$this->translated);
            }

            public function derivedColumn(array $segments): string
            {
                return implode('_', $segments);
            }
        };

        /** @And the source keys derived from it */
        $sourceKeys = new SourceKeys(naming: $naming);

        /** @And the descriptor of a type */
        $descriptor = Descriptors::of(type: Amount::class);

        /** @When the keys are resolved twice */
        $keys = $sourceKeys->of(descriptor: $descriptor);

        /** @Then the second resolution translates nothing again */
        self::assertSame($keys, $sourceKeys->of(descriptor: $descriptor));
    }

    public function testCreateWhenNamingIsSnakeCaseThenADedicatedEngineIsBuilt(): void
    {
        /** @Given a snake_case mapper */
        $mapper = Mapper::create()->withNaming(namingStrategy: SnakeCase::create());

        /** @When its backing engine is read */
        $engine = new ReflectionProperty(class: Mapper::class, property: 'engine')->getValue($mapper);

        /** @Then a dedicated engine is built instead of the shared identity one */
        self::assertNotSame(Engine::identity(), $engine);
    }

    public function testFactoryWhenInvokedTwiceThenItsParametersAreReflectedOnce(): void
    {
        /** @Given an engine */
        $engine = new Engine(mappings: [], strategy: Identity::create(), keyPolicy: KeyPolicy::lenient());

        /** @And the invoker of its factories */
        $invoker = new ReflectionProperty(class: Engine::class, property: 'factoryInvoker')->getValue($engine);

        /** @And a reader for the memoized factories */
        $factories = new ReflectionProperty(class: FactoryInvoker::class, property: 'factories');

        /** @When invoked twice */
        $engine->factoryRead(type: CalendarEvent::class, method: 'of', source: ['title' => 'launch']);
        $first = array_first($factories->getValue($invoker));
        $engine->factoryRead(type: CalendarEvent::class, method: 'of', source: ['title' => 'review']);
        $second = array_first($factories->getValue($invoker));

        /** @Then the second invocation reuses the reflected parameters */
        self::assertSame($first, $second);
    }

    public function testCreateWhenAMappingIsRegisteredThenADedicatedEngineIsBuilt(): void
    {
        /** @Given a mapper with a registered mapping */
        $mapper = Mapper::create()->withMapping(type: Amount::class, mapping: Layout::from(paths: []));

        /** @When its backing engine is read */
        $engine = new ReflectionProperty(class: Mapper::class, property: 'engine')->getValue($mapper);

        /** @Then a dedicated engine is built instead of the shared identity one */
        self::assertNotSame(Engine::identity(), $engine);
    }

    public function testCreateWhenRejectingMissingKeysThenADedicatedEngineIsBuilt(): void
    {
        /** @Given a mapper that rejects missing keys */
        $mapper = Mapper::create()->rejectingMissingKeys();

        /** @When its backing engine is read */
        $engine = new ReflectionProperty(class: Mapper::class, property: 'engine')->getValue($mapper);

        /** @Then a dedicated engine is built instead of the shared identity one */
        self::assertNotSame(Engine::identity(), $engine);
    }

    public function testCreateWhenRejectingUnknownKeysThenADedicatedEngineIsBuilt(): void
    {
        /** @Given a mapper that rejects unknown keys */
        $mapper = Mapper::create()->rejectingUnknownKeys();

        /** @When its backing engine is read */
        $engine = new ReflectionProperty(class: Mapper::class, property: 'engine')->getValue($mapper);

        /** @Then a dedicated engine is built instead of the shared identity one */
        self::assertNotSame(Engine::identity(), $engine);
    }

    public function testIdentityEngineWhenInvokedTwiceThenTheSameInstanceIsReturned(): void
    {
        /** @When invoked twice */
        $first = Engine::identity();
        $second = Engine::identity();

        /** @Then the same engine instance is returned */
        self::assertSame($first, $second);
    }

    public function testDescriptorOfTypeWhenInvokedTwiceThenTheSameInstanceIsReturned(): void
    {
        /** @When invoked twice for the same target type */
        $first = Descriptors::of(type: Amount::class);
        $second = Descriptors::of(type: Amount::class);

        /** @Then the same descriptor instance is returned */
        self::assertSame($first, $second);
    }

    public function testFindWhenMappingsArePresentAndTypeIsUnknownThenTheMissIsMemoized(): void
    {
        /** @Given a registry holding a mapping for the Tag type */
        $registry = new MappingRegistry(mappings: [Tag::class => Layout::from(paths: [])]);

        /** @And a reader for its memoized lookups */
        $resolved = new ReflectionProperty(class: MappingRegistry::class, property: 'resolved');

        /** @When a lookup misses an unrelated type */
        $found = $registry->find(type: Amount::class);

        /** @Then no mapping is returned */
        self::assertNull($found);

        /** @And the miss is memoized */
        self::assertNotEmpty($resolved->getValue($registry));
    }

    public function testLayoutTreeWhenResolvedTwiceForSameTypeAndEngineThenItIsMemoized(): void
    {
        /** @Given the layout trees of a mapping without overrides */
        $trees = new LayoutTrees(overrides: []);

        /** @And the context of an engine reading an Amount */
        $context = Context::reading(type: Amount::class, engine: Engine::identity());

        /** @When resolved twice for the same type and engine */
        $first = $trees->treeFor(context: $context);
        $second = $trees->treeFor(context: $context);

        /** @Then the same memoized layout tree instance is returned */
        self::assertSame($first, $second);
    }

    public function testDeclaredFactoryWhenInvokedTwiceThenItsParametersAreReflectedOnce(): void
    {
        /** @Given an engine */
        $engine = new Engine(mappings: [], strategy: Identity::create(), keyPolicy: KeyPolicy::lenient());

        /** @And a builder of types that declare their factory */
        $builder = new FactoryBuilder(
            naming: Identity::create(),
            keyPolicy: KeyPolicy::lenient(),
            sourceKeys: new SourceKeys(naming: Identity::create()),
            valueReader: new ReflectionProperty(class: Engine::class, property: 'valueReader')->getValue($engine)
        );

        /** @And a reader for the memoized factories */
        $factories = new ReflectionProperty(class: FactoryBuilder::class, property: 'factories');

        /** @When invoked twice */
        $builder->fromEntries(source: ['startAt' => 8], descriptor: Descriptors::of(type: Shift::class));
        $first = array_first($factories->getValue($builder));
        $builder->fromEntries(source: ['startAt' => 9], descriptor: Descriptors::of(type: Shift::class));
        $second = array_first($factories->getValue($builder));

        /** @Then the second invocation reuses the reflected parameters */
        self::assertSame($first, $second);
    }

    public function testToPropertiesWhenInvokedTwiceWithTheSamePathsThenTheLayoutIsBuiltOnce(): void
    {
        /** @Given an engine */
        $engine = new Engine(mappings: [], strategy: Identity::create(), keyPolicy: KeyPolicy::lenient());

        /** @And a reader for its memoized layouts */
        $layouts = new ReflectionProperty(class: Engine::class, property: 'layouts');

        /** @When invoked twice */
        $engine->arguments(type: Amount::class, paths: ['amount' => 'total'], source: ['total' => 1]);
        $first = array_first($layouts->getValue($engine));
        $engine->arguments(type: Amount::class, paths: ['amount' => 'total'], source: ['total' => 2]);
        $second = array_first($layouts->getValue($engine));

        /** @Then the second invocation reuses the layout */
        self::assertSame($first, $second);
    }

    public function testFindWhenMappingsArePresentAndTypeIsCompatibleThenTheParentMappingIsReturned(): void
    {
        /** @Given a mapping */
        $mapping = Layout::from(paths: []);

        /** @And a registry holding it under the parent Tag type */
        $registry = new MappingRegistry(mappings: [Tag::class => $mapping]);

        /** @When a lookup resolves a subclass of the registered type */
        $found = $registry->find(type: SpecializedTag::class);

        /** @Then the mapping of the parent type is returned */
        self::assertSame($mapping, $found);
    }
}
