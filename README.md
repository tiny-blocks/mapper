# Mapper

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/mapper/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Mapper](#mapper-1)
    + [Configuration](#configuration)
    + [FactoryMethod](#factorymethod)
    + [Factory](#factory)
    + [Codec](#codec)
    + [ScalarCodec](#scalarcodec)
    + [ConfigurableScalar](#configurablescalar)
    + [Structured](#structured)
    + [Subtype](#subtype)
    + [ElementType](#elementtype)
    + [IterableMappable](#iterablemappable)
    + [Layout](#layout)
    + [JsonColumn](#jsoncolumn)
    + [Transient](#transient)
    + [SnakeCase](#snakecase)
    + [Identity](#identity)
    + [NamingStrategy](#namingstrategy)
    + [Mapping](#mapping)
    + [MappingContext](#mappingcontext)
    + [Serializer](#serializer)
    + [Deserializer](#deserializer)
    + [Mappable](#mappable)
    + [MappableBehavior](#mappablebehavior)
    + [Serializable](#serializable)
    + [Deserializable](#deserializable)
    + [JsonBehavior](#jsonbehavior)
    + [KeyPreservation](#keypreservation)
    + [NullPreservation](#nullpreservation)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

[Mapper](https://tiny-blocks.github.io/mapper/) maps PHP objects to and from arrays, JSON, and iterables. It handles
nested objects, enums, dates, value objects, and typed collections, and it reads and writes flat database rows. The
mapped classes need no interface, trait, or attribute of the library.

**The mapper does not call the constructor of the target.** It fills the properties through reflection, so a rule
written in a constructor does not run. For data that comes from outside, such as an HTTP request, give each type that
guards a rule a factory, with [FactoryMethod](#factorymethod) or [Factory](#factory).

## Installation

```bash
composer require tiny-blocks/mapper
```

## How to use

Create a mapper, configure it once, and use it to read and to write.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\SnakeCase;

enum Currency: string
{
    case BRL = 'BRL';
    case USD = 'USD';
}

final readonly class Money
{
    public function __construct(public int $cents, public Currency $currency)
    {
    }
}

final readonly class Order
{
    public function __construct(
        public string $id,
        public Money $total,
        public DateTimeImmutable $placedAt,
        public ?string $coupon = null
    ) {
    }
}

$mapper = Mapper::create()->withNaming(namingStrategy: SnakeCase::create());

$order = $mapper->toObject(type: Order::class, source: [
    'id'        => 'ord-1',
    'total'     => ['cents' => 500, 'currency' => 'BRL'],
    'placed_at' => '2026-01-01T10:00:00+00:00'
]);

$order->total->currency; # Currency::BRL

$mapper->toJson(source: $order, configuration: Configuration::default()->omittingNulls());
# {"id":"ord-1","total":{"cents":500,"currency":"BRL"},"placed_at":"2026-01-01T10:00:00+00:00"}
```

The short examples below use the same classes, `$mapper`, and `$order`, and the classes of the namespace
`TinyBlocks\Mapper`.

The exceptions are in `TinyBlocks\Mapper\Exceptions`. `UnmappableSource`, `UnexpectedKey`, and `UnknownSubtype`
implement `MappingFailure`, so one `catch` of this interface takes every refused source. An exception raised by your own
factory, codec, or mapping reaches the caller unchanged, except a native `TypeError` or `ValueError`, which becomes
`UnmappableSource`. See [Mapper::rejectingInvalidValues](#mapperrejectinginvalidvalues) to change it.

### Mapper

Reads and writes objects. It is immutable: each method that configures it returns a new one, so an instance can be
shared. It implements [Serializer](#serializer) and [Deserializer](#deserializer).

#### Mapper::create

Creates a mapper without mappings. The keys are the names of the properties, and a missing or an unknown key is
accepted.

```php
Mapper::create()->toArray(source: $order->total); # ['cents' => 500, 'currency' => 'BRL']
```

#### Mapper::withNaming

Sets how the names of the properties become the keys of the source and of the output, with a
[NamingStrategy](#namingstrategy). [Identity](#identity) is the default.

```php
Mapper::create()->withNaming(namingStrategy: SnakeCase::create())->toArray(source: $order)['placed_at'];
# 2026-01-01T10:00:00+00:00
```

#### Mapper::withMapping

Registers the rule of a type. It applies wherever the type appears, nested or not, and to the classes that extend or
implement it. The exact class wins over a parent. Between two registered parents, the one registered first wins.

```php
$days = Codec::from(
    decode: static fn(string $day): DateTimeImmutable => new DateTimeImmutable($day),
    encode: static fn(DateTimeImmutable $day): string => $day->format('Y-m-d')
);
$mapper->withMapping(type: DateTimeImmutable::class, mapping: $days)->toArray(source: $order)['placed_at']; # 2026-01-01
```

| Mapping         | Use it to                                       |
|-----------------|-------------------------------------------------|
| `FactoryMethod` | Build the object through its own static method. |
| `Codec`         | Convert the object to a scalar and back.        |
| `Structured`    | Keep the shape of a single-property object.     |
| `Subtype`       | Pick a concrete class by a field.               |
| `Layout`        | Map a flat row to a nested object.              |
| `Mapping`       | Write a rule of your own.                       |

Each one has its own section below, with an example.

Raises `InvalidSubtypeCase` when a class of a [Subtype](#subtype) does not extend or implement the registered type.

#### Mapper::rejectingMissingKeys

Refuses a source without the key of a property that has no default.

```php
$mapper->rejectingMissingKeys()->toObject(type: Money::class, source: ['cents' => 500]);
# Raises UnmappableSource: Missing source key "currency" while mapping Money.
```

#### Mapper::rejectingUnknownKeys

Refuses a source with a key that matches no property and that no parameter of the factory of the type reads. By default,
such a key is ignored.

```php
$source = ['cents' => 500, 'currency' => 'BRL', 'admin' => true];
$mapper->rejectingUnknownKeys()->toObject(type: Money::class, source: $source);
# Raises UnexpectedKey: Unknown source key "admin" while mapping Money.
```

A [FactoryMethod](#factorymethod) with one parameter that accepts an array takes the whole source as its value, so no
key of that source is unknown.

#### Mapper::rejectingInvalidValues

Turns an exception of your own factory, codec, mapping, `createFrom`, or set hook into `UnmappableSource`, as for any
other refused value. The message names the place, and `getPrevious()` leads to your exception. An `Error` is not turned.
With the `Price` of [FactoryMethod::using](#factorymethodusing):

```php
$mapper->rejectingInvalidValues()->toObject(type: Price::class, source: ['cents' => -1]);
# Raises UnmappableSource: Cannot map the source to Price: A price cannot be negative.
```

#### Mapper::toObject

Builds an object from an array, a JSON text, or any iterable. Every property is filled, private and inherited ones
included.

```php
$mapper->toObject(type: Money::class, source: ['cents' => 500, 'currency' => 'BRL'])->cents; # 500
$mapper->toObject(type: Money::class, source: '{"cents":"500","currency":"BRL"}')->cents;    # 500
```

A value is converted to the type of its property only when nothing is lost:

| Property         | Value in the source                                                      |
|------------------|--------------------------------------------------------------------------|
| `int`            | An integer, a boolean, or a text that holds an integer. Not `12.7`.      |
| `float`          | A number, or a text that holds one.                                      |
| `string`         | A text, a number, or a boolean.                                          |
| `bool`           | A boolean, a number, or one of the texts below.                          |
| Backed enum      | The value of a case.                                                     |
| Pure enum        | The name of a case.                                                      |
| Date             | A date text or a Unix timestamp. An empty or impossible date is refused. |
| Object           | An array with its properties, or an instance of the class.               |
| `array`, `mixed` | Anything the type accepts, kept as it comes.                             |
| Union            | A value of one of its types, or one that converts to it without loss.    |

The texts `1`, `true`, `on`, and `yes` are true. `0`, `false`, `off`, `no`, and the empty text are false. Any other text
is refused.

A date without an offset takes the default timezone of PHP.

Objects inside an `array` property stay arrays, since PHP does not tell their class. Use a typed collection, with
[ElementType](#elementtype).

An integer in a JSON text that is too large for PHP is read as text. Declare the property as `string` to keep all the
digits of a long identifier.

A key that is absent takes the default of the promoted constructor parameter or of the property. A key that is present
wins over the default, even with `null`.

```php
$mapper->toObject(type: Order::class, source: ['id' => 'ord-2'])->coupon; # null
```

Without a default, the property stays uninitialized, which allows a partial read. PHP raises an `Error` when that
property is read, and a write leaves it out. A
[single-property object](#01-why-is-an-object-with-one-property-written-as-its-value-alone) and a factory refuse the
source instead. To refuse it always, use [Mapper::rejectingMissingKeys](#mapperrejectingmissingkeys).

In a child class with a constructor of its own, that constructor gives the defaults of the promoted properties it
inherits.

Raises `UnmappableSource` when a value does not fit its property, the JSON is malformed, the type cannot be
instantiated, or a factory, codec, or mapping of your own gives an object of another class. The message names the
property, and `getPrevious()` returns the cause, if any. **The message can hold received values. Log it, and do not
return it in the response of an API.**

#### Mapper::toObjectOrNull

Returns `null` for a `null` source, and works as [Mapper::toObject](#mappertoobject) for any other.

```php
$mapper->toObjectOrNull(type: Money::class, source: null); # null
```

#### Mapper::toProperties

Returns the values of a row by property name, without building the object. Use it for a row that has only part of the
columns, as in a partial update. Pass the `paths` of [Layout::from](#layoutfrom) in the call, since a registered
[Layout](#layout) is not used.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;

final readonly class Product
{
    public function __construct(public string $name, public int $cents, public DateTimeImmutable $updatedAt)
    {
    }
}

$row = ['title' => 'Pear', 'cents' => '90'];

Mapper::create()->toProperties(type: Product::class, paths: ['name' => 'title'], source: $row);
# ['name' => 'Pear', 'cents' => '90']
```

A property with no column in the row is left out, and a column of no property is ignored. A null column gives a null.

Objects, enums, and dates are built. **Scalars are not converted**, so the text `'90'` stays a text for an integer
property. Only a value that PHP would alter is, such as the text of a boolean.

Raises `RecursiveLayout` and `UnmappableSource` as a [Layout](#layout) does.

#### Mapper::toArray

Writes an object as an array. It accepts a [Configuration](#configuration).

```php
$mapper->toArray(source: $order->total); # ['cents' => 500, 'currency' => 'BRL']
```

| Value                      | Written as                                                   |
|----------------------------|--------------------------------------------------------------|
| Backed enum                | The value of the case.                                       |
| Pure enum                  | The name of the case.                                        |
| Date                       | ISO 8601 text in seconds, with its offset.                   |
| Time zone, `Uri`, or `Url` | Its text.                                                    |
| Array or `Traversable`     | Its elements, under their keys.                              |
| Single-property object     | The value it holds.                                          |
| Any other object           | Its properties by name, private and inherited ones included. |

**A `DateInterval` is written as an empty array, without an error.** Register a [Codec](#codec) for it.

A property that is computed by a `get` hook is written and never read. A value that is not an array, such as a date,
comes in a list with one element. The FAQ explains the
[single-property object](#01-why-is-an-object-with-one-property-written-as-its-value-alone).

Raises `UnmappableSource` for an object that contains itself.

#### Mapper::toArrayOrNull

Returns `null` for a `null` source, and works as [Mapper::toArray](#mappertoarray) for any other.

```php
$mapper->toArrayOrNull(source: null); # null
```

#### Mapper::toJson

Writes an object as JSON, in the form of [Mapper::toArray](#mappertoarray). It accepts a
[Configuration](#configuration).

```php
$mapper->toJson(source: $order->total); # {"cents":500,"currency":"BRL"}
```

Raises `UnmappableSource` for an object that contains itself, and for a value that JSON cannot hold, such as `INF` or a
text that is not valid UTF-8.

#### Mapper::toJsonOrNull

Returns `null` for a `null` source, and works as [Mapper::toJson](#mappertojson) for any other.

```php
$mapper->toJsonOrNull(source: null); # null
```

#### Mapper::hasMapping

Tells whether a registered mapping applies to a type. Use it to add a rule of your own to a mapper that you receive,
without replacing the one it has. The attributes of a class are not mappings of the mapper, so they do not count.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Mapper;

$codec = Codec::from(
    decode: static fn(string $duration): DateInterval => new DateInterval(duration: $duration),
    encode: static fn(DateInterval $interval): string => $interval->format('P%yY%mM%dDT%hH%iM%sS')
);

$received = Mapper::create();
$completed = $received->hasMapping(type: DateInterval::class)
    ? $received
    : $received->withMapping(type: DateInterval::class, mapping: $codec);

$received->hasMapping(type: DateInterval::class);  # false
$completed->hasMapping(type: DateInterval::class); # true
```

### Configuration

The options of one write, for [Mapper::toArray](#mappertoarray) and [Mapper::toJson](#mappertojson). It is immutable, so
each option returns a new one.

A class that writes itself can accept a `Configuration` and apply it with the methods that start at
[Configuration::omits](#configurationomits).

#### Configuration::default

Creates a configuration that keeps every key, property, and null, and writes dates in seconds.

```php
$mapper->toJson(source: $order->total, configuration: Configuration::default()); # {"cents":500,"currency":"BRL"}
```

#### Configuration::omitting

Leaves out the named properties at every depth, nested objects included. Use the names of the properties, not the keys
of the output.

```php
$mapper->toArray(source: $order, configuration: Configuration::default()->omitting('placedAt', 'cents'));
# ['id' => 'ord-1', 'total' => ['currency' => 'BRL'], 'coupon' => null]
```

An object that is written as a single value has no name of its own in the output. Omit the property that holds it. To
leave a property out of every call, use [Transient](#transient).

#### Configuration::omittingNulls

Leaves out the object properties that are null, at every depth. The nulls inside arrays stay.

```php
$configuration = Configuration::default()->omitting('total', 'placedAt')->omittingNulls();
$mapper->toArray(source: $order, configuration: $configuration); # ['id' => 'ord-1']
```

#### Configuration::discardingKeys

Writes arrays and collections as lists. The names of the object properties stay, but **a map inside a property, such as
`['color' => 'red']`, loses its keys too**.

```php
$stock = new ArrayObject(['pear' => 3, 'fig' => 8]);
$mapper->toArray(source: $stock, configuration: Configuration::default()->discardingKeys()); # [3, 8]
```

#### Configuration::preservingEmptyObjects

Writes an object without fields as `{}` in JSON, instead of `[]`. It applies at every depth and to a
[JsonColumn](#jsoncolumn). An empty array and an empty collection stay `[]`.

```php
$configuration = Configuration::default()->omitting('cents', 'currency', 'placedAt')->omittingNulls();
$mapper->toJson(source: $order, configuration: $configuration);                           # {"id":"ord-1","total":[]}
$mapper->toJson(source: $order, configuration: $configuration->preservingEmptyObjects()); # {"id":"ord-1","total":{}}
```

In the result of `toArray`, and of [MappingContext::write](#mappingcontextwrite), a nested object without fields is an
empty `ArrayObject`, which `json_encode` writes as `{}`. The mapper reads it back.

#### Configuration::preservingMicroseconds

Writes dates with their microseconds. A date written by a [Codec](#codec) or a [ScalarCodec](#scalarcodec) keeps the
format of the codec, unless its class is a [ConfigurableScalar](#configurablescalar).

```php
$mapper->toArray(source: $order->placedAt, configuration: Configuration::default()->preservingMicroseconds());
# ['2026-01-01T10:00:00.000000+00:00']
```

#### Configuration::omits

Tells whether the property is omitted.

```php
Configuration::default()->omitting('id')->omits(field: 'id'); # true
```

#### Configuration::omitsNulls

Tells whether null properties are omitted.

```php
Configuration::default()->omitsNulls(); # false
```

#### Configuration::retainFields

Returns the array without the omitted properties.

```php
Configuration::default()->omitting('id')->retainFields(fields: ['id' => 7, 'name' => 'Ada']); # ['name' => 'Ada']
```

#### Configuration::arrangeKeys

Returns the elements as they are, or as a list when the keys are discarded.

```php
Configuration::default()->discardingKeys()->arrangeKeys(values: ['a' => 1, 'b' => 2]); # [1, 2]
```

#### Configuration::formatDate

Returns the date as text, in seconds or in microseconds.

```php
Configuration::default()->formatDate(date: $order->placedAt); # 2026-01-01T10:00:00+00:00
```

#### Configuration::preservesEmptyObjects

Tells whether an object without fields is `{}` in JSON.

```php
Configuration::default()->preservingEmptyObjects()->preservesEmptyObjects(); # true
```

#### Configuration::preservesMicroseconds

Tells whether dates are written with their microseconds.

```php
Configuration::default()->preservesMicroseconds(); # false
```

### FactoryMethod

Builds the object through one of its own public static methods, so its rules run on every read, nested reads included.
It is registered in the mapper, so the class stays free of the library. To declare the method in the class, use
[Factory](#factory). Both follow the rules below.

The parameters must have the names of the properties. One without a key in the source takes its default, or raises
`UnmappableSource` when it has none.

Writing does not use the factory. The properties are written as in any other object, so the factory must accept the form
in which they are written.

A method that does not exist raises a native `ReflectionException` on a read.

#### FactoryMethod::using

Creates the mapping from the name of the method.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\Mapper;

final readonly class Price
{
    private function __construct(public int $cents, public string $currency)
    {
    }

    public static function of(int $cents, string $currency = 'BRL'): Price
    {
        if ($cents < 0) {
            throw new DomainException('A price cannot be negative.');
        }

        return new Price(cents: $cents, currency: strtoupper($currency));
    }
}

$mapper = Mapper::create()->withMapping(type: Price::class, mapping: FactoryMethod::using(method: 'of'));

$mapper->toObject(type: Price::class, source: ['cents' => 500, 'currency' => 'usd'])->currency; # USD
$mapper->toObject(type: Price::class, source: ['cents' => 500])->currency;                      # BRL

try {
    $mapper->toObject(type: Price::class, source: ['cents' => -1]);
} catch (DomainException $failure) {
    $failure->getMessage(); # A price cannot be negative.
}
```

A factory with one parameter reads a text as the value itself, and not as JSON. When the parameter accepts an array, it
receives the whole array.

### Factory

`#[Factory]` names the public static method that builds the object in the class itself, so no mapping has to be
registered. It follows the rules of [FactoryMethod](#factorymethod), and reads the same sources as
[Mapper::toObject](#mappertoobject), JSON included.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Factory;
use TinyBlocks\Mapper\Mapper;

#[Factory(method: 'between')]
final readonly class Shift
{
    private function __construct(public int $startAt, public int $endAt)
    {
    }

    public static function between(int $startAt, int $endAt): Shift
    {
        return $startAt < $endAt
            ? new Shift(startAt: $startAt, endAt: $endAt)
            : throw new DomainException('A shift must end after its start.');
    }
}

$mapper = Mapper::create();

$mapper->toObject(type: Shift::class, source: '{"startAt":9,"endAt":17}')->endAt; # 17

try {
    $mapper->toObject(type: Shift::class, source: ['startAt' => 17, 'endAt' => 9]);
} catch (DomainException $failure) {
    $failure->getMessage(); # A shift must end after its start.
}
```

In a class with a single property, the name of the parameter is free. The object is read from its value alone or from an
array with the name of the property.

In that class, a variadic parameter reads a list and converts each element to the type of the parameter.

**A subclass inherits neither `#[Factory]` nor [ScalarCodec](#scalarcodec).** Repeat the attribute there, or it does not
apply to the subclass.

A `Traversable` that is not an [IterableMappable](#iterablemappable) is written as its elements. To be read back from
them, it needs a factory with a variadic parameter. Without it, the read raises `UnmappableSource`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Factory;
use TinyBlocks\Mapper\Mapper;

#[Factory(method: 'of')]
final readonly class Scores implements IteratorAggregate
{
    private function __construct(private array $values)
    {
    }

    public static function of(int ...$values): Scores
    {
        return new Scores(values: $values);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->values);
    }
}

$mapper = Mapper::create();

$mapper->toArray(source: $mapper->toObject(type: Scores::class, source: [7, 9])); # [7, 9]
```

### Codec

Converts an object to a scalar and back. Use it when the text or number that represents the object is not what its
properties hold, such as a day kept in a date with time.

#### Codec::from

Creates the mapping from two closures.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Mapper;

final readonly class Day
{
    public function __construct(public DateTimeImmutable $value)
    {
    }
}

final readonly class Booking
{
    public function __construct(public string $room, public Day $checkIn)
    {
    }
}

$mapper = Mapper::create()->withMapping(type: Day::class, mapping: Codec::from(
    decode: static fn(string $day): Day => new Day(value: new DateTimeImmutable($day)),
    encode: static fn(Day $day): string => $day->value->format('Y-m-d')
));

$booking = $mapper->toObject(type: Booking::class, source: ['room' => '101', 'checkIn' => '2026-05-23']);

$mapper->toArray(source: $booking); # ['room' => '101', 'checkIn' => '2026-05-23']

$mapper->toArray(source: $mapper->toObject(type: Day::class, source: '2026-05-23')); # ['2026-05-23']
```

`decode` receives the source as it comes, so a JSON text is not decoded before it.

### ScalarCodec

`#[ScalarCodec]` names the methods of the class that convert it to a scalar and back, so no mapping has to be
registered. `decode` is a public static method, and `encode` is a public one. Repeat the attribute to read from more
than one type.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\ScalarCodec;

#[ScalarCodec(decode: 'fromLabel', encode: 'toLabel')]
#[ScalarCodec(decode: 'fromNumber', encode: 'toLabel')]
final readonly class Version
{
    private function __construct(private string $label)
    {
    }

    public static function fromLabel(string $label): Version
    {
        return new Version(label: $label);
    }

    public static function fromNumber(int $number): Version
    {
        return new Version(label: sprintf('v%d', $number));
    }

    public function toLabel(): string
    {
        return $this->label;
    }
}

final readonly class Release
{
    public function __construct(public string $name, public Version $version)
    {
    }
}

$mapper = Mapper::create();
$release = $mapper->toObject(type: Release::class, source: ['name' => 'Aurora', 'version' => 7]);

$mapper->toArray(source: $release);                                 # ['name' => 'Aurora', 'version' => 'v7']
$mapper->toObject(type: Version::class, source: ['v8'])->toLabel(); # v8
```

A read uses the attribute whose `decode` parameter has the type of the source, or else the first one that accepts it. It
raises `UnmappableSource` when there is none. A text passed to `toObject` reaches `decode` as it is, without being read
as JSON. A write uses the first attribute.

### ConfigurableScalar

An interface for a class with [ScalarCodec](#scalarcodec) that holds a date, so that it keeps its microseconds under
[Configuration::preservingMicroseconds](#configurationpreservingmicroseconds).

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\ConfigurableScalar;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\ScalarCodec;

#[ScalarCodec(decode: 'fromText', encode: 'toText')]
final readonly class Checkpoint implements ConfigurableScalar
{
    private function __construct(private DateTimeImmutable $moment)
    {
    }

    public static function fromText(string $text): Checkpoint
    {
        return new Checkpoint(moment: new DateTimeImmutable($text));
    }

    public function toText(): string
    {
        return $this->moment->format(DATE_ATOM);
    }

    public function toScalar(Configuration $configuration): string
    {
        return $configuration->formatDate(date: $this->moment);
    }
}

$mapper = Mapper::create();
$checkpoint = Checkpoint::fromText(text: '2026-01-01T10:00:00.123456+00:00');

$mapper->toArray(source: $checkpoint); # ['2026-01-01T10:00:00+00:00']

$mapper->toArray(source: $checkpoint, configuration: Configuration::default()->preservingMicroseconds());
# ['2026-01-01T10:00:00.123456+00:00']
```

#### ConfigurableScalar::toScalar

Returns the scalar that represents the object, in a form that `decode` reads. It takes the place of `encode` only when
the microseconds are preserved.

```php
$checkpoint = Checkpoint::fromText(text: '2026-01-01T10:00:00.123456+00:00');
$configuration = Configuration::default()->preservingMicroseconds();
$checkpoint->toScalar(configuration: $configuration); # 2026-01-01T10:00:00.123456+00:00
```

### Structured

Keeps the shape of a [single-property object](#01-why-is-an-object-with-one-property-written-as-its-value-alone), for a
reader that expects an object and not the value alone.

#### Structured::create

Creates the mapping.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Structured;

final readonly class Organization
{
    public function __construct(public string $registration)
    {
    }
}

$organization = new Organization(registration: 'org-1');
$structured = Mapper::create()->withMapping(type: Organization::class, mapping: Structured::create());

Mapper::create()->toArray(source: $organization); # ['org-1']
$structured->toArray(source: $organization);      # ['registration' => 'org-1']

$structured->toObject(type: Organization::class, source: ['registration' => 'org-1'])->registration; # org-1
```

### Subtype

Picks the concrete class by the value of a field, and writes that field back.

**The field replaces a property of the same name on a write.** Choose a name that no class uses for something else.

A read raises `UnknownSubtype` when the value matches no class or the field is absent, and there is no `default`. A
write raises it for an object of a class that is not in the list.

#### Subtype::by

Creates the mapping from the concrete classes. The value of each one is its class name, without the namespace, in the
naming convention.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Subtype;

abstract readonly class PaymentMethod
{
}

final readonly class BankSlip extends PaymentMethod
{
    public function __construct(public string $barcode)
    {
    }
}

final readonly class CreditCard extends PaymentMethod
{
    public function __construct(public string $token)
    {
    }
}

$types = [BankSlip::class, CreditCard::class];
$mapper = Mapper::create()->withMapping(type: PaymentMethod::class, mapping: Subtype::by(field: 'type', types: $types));

$method = $mapper->toObject(type: PaymentMethod::class, source: ['type' => 'credit_card', 'token' => 'tok-1']);

$method::class;                    # CreditCard
$mapper->toArray(source: $method); # ['token' => 'tok-1', 'type' => 'credit_card']

$cases = Subtype::by(field: 'type', types: $types, default: static fn(): BankSlip => new BankSlip(barcode: 'none'));
$lenient = Mapper::create()->withMapping(type: PaymentMethod::class, mapping: $cases);

$lenient->toObject(type: PaymentMethod::class, source: ['type' => 'cash'])->barcode; # none
```

| Parameter | Meaning                                                                                                |
|-----------|--------------------------------------------------------------------------------------------------------|
| `field`   | The key that holds the value.                                                                          |
| `types`   | The concrete classes.                                                                                  |
| `naming`  | The convention of the values, a `NamingStrategy`. `SnakeCase` when omitted.                            |
| `default` | A closure without parameters that returns the object for an unknown value. Without it, the read fails. |

Raises `InvalidSubtypeCase` when a class does not exist, or two of them have the same value.

#### Subtype::from

Creates the mapping with a chosen value for each class, for a contract that has values of its own. The value stays the
same when a class is renamed. With two values for one class, both are read and the first is written.

```php
$cases = Subtype::from(cases: ['cc' => CreditCard::class, 'slip' => BankSlip::class], field: 'type', default: null);
$chosen = Mapper::create()->withMapping(type: PaymentMethod::class, mapping: $cases);

$chosen->toArray(source: new CreditCard(token: 'tok-1')); # ['token' => 'tok-1', 'type' => 'cc']
```

A `default` of null refuses an unknown value, as an omitted one does in [Subtype::by](#subtypeby).

A text that is a whole number, such as `'1'`, becomes a number as a key of a PHP array, so it is written as a number.
Both forms are read.

### ElementType

`#[ElementType]` names the class of the elements of a typed collection, which can be any object, an enum, or a date.
**Without it, the elements are kept as they come**, so objects stay arrays. A subclass without its own takes the one of
its nearest parent.

The `Collection` of [tiny-blocks/collection](https://github.com/tiny-blocks/collection) implements
[IterableMappable](#iterablemappable) already, so a class that extends it needs only this attribute. The example of
[IterableMappable](#iterablemappable) uses it in a class of your own.

An element that cannot be built raises `UnmappableSource`, and the message names its key.

### IterableMappable

The interface of a typed collection. It extends [Serializable](#serializable). The mapper builds the elements, passes
them to `createFrom`, and writes the collection by iterating it.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\ElementType;
use TinyBlocks\Mapper\IterableMappable;
use TinyBlocks\Mapper\Mapper;

final readonly class Refund
{
    public function __construct(public string $reference, public int $cents)
    {
    }
}

#[ElementType(Refund::class)]
final readonly class Refunds implements IteratorAggregate, IterableMappable
{
    private function __construct(private array $elements)
    {
    }

    public static function createFrom(iterable $elements): static
    {
        return new static(elements: iterator_to_array($elements));
    }

    public function toJson(): string
    {
        return Mapper::create()->toJson(source: $this);
    }

    public function toArray(): array
    {
        return Mapper::create()->toArray(source: $this);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->elements);
    }
}

$refunds = Mapper::create()->toObject(type: Refunds::class, source: '[{"reference":"r-1","cents":100}]');

iterator_to_array($refunds)[0]->reference; # r-1
$refunds->toArray();                       # [['reference' => 'r-1', 'cents' => 100]]
```

#### IterableMappable::createFrom

Returns the collection of the elements it receives, which are built already.

```php
$refunds = Refunds::createFrom(elements: [new Refund(reference: 'r-2', cents: 300)]);
$refunds->toJson(); # [{"reference":"r-2","cents":300}]
```

### Layout

Maps a flat database row to a nested object and back. The column of a nested property is the path to it, joined by the
[NamingStrategy](#namingstrategy), so most columns need no declaration.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\SnakeCase;

final readonly class Camera
{
    public function __construct(public string $serialNumber, public int $shotCount)
    {
    }
}

final readonly class Studio
{
    public function __construct(public string $name, public ?Camera $mainCamera)
    {
    }
}

$mapper = Mapper::create()
    ->withNaming(namingStrategy: SnakeCase::create())
    ->withMapping(type: Studio::class, mapping: Layout::from(paths: []));

$row = ['name' => 'North', 'main_camera_serial_number' => 'sn-1', 'main_camera_shot_count' => 7];
$studio = $mapper->toObject(type: Studio::class, source: $row);

$studio->mainCamera->shotCount;             # 7
$mapper->toArray(source: $studio) === $row; # true

$mapper->toObject(type: Studio::class, source: ['name' => 'South'])->mainCamera; # null

$mapper->toArray(source: new Studio(name: 'South', mainCamera: null));
# ['name' => 'South', 'main_camera_serial_number' => null, 'main_camera_shot_count' => null]
```

A nested object that allows null is read as null when all of its columns are null or absent, as in a `LEFT JOIN` without
a match.

An absent column takes the default of its property, or is read as null. A property that has no default and does not
allow null raises `UnmappableSource`.

A type with a [Codec](#codec) or a [ScalarCodec](#scalarcodec) takes a single column.

**A nested type with a [Subtype](#subtype) or a [Mapping](#mapping) of your own does not write its columns.** Declare a
[JsonColumn](#jsoncolumn) for it, or the data of the concrete class is lost.

`omitting` and `omittingNulls` leave out columns, and `rejectingUnknownKeys` refuses a column of no property.

A read or a write raises `RecursiveLayout` when a type contains itself, since it has no fixed list of columns. Declare
the repeated path, usually with a [JsonColumn](#jsoncolumn).

#### Layout::from

Creates the mapping. `paths` declares the columns that do not follow the convention. Each key is the path of a property,
with a dot between the levels. The value is the name of the column, or a [JsonColumn](#jsoncolumn).

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;

final readonly class Address
{
    public function __construct(public string $city, public string $street)
    {
    }
}

final readonly class Supplier
{
    public function __construct(public string $name, public Address $address)
    {
    }
}

$mapper = Mapper::create()->withMapping(type: Supplier::class, mapping: Layout::from(paths: [
    'name'         => 'full_name',
    'address.city' => 'town'
]));

$row = ['full_name' => 'Ada', 'town' => 'London', 'addressStreet' => 'Baker Street'];

$mapper->toObject(type: Supplier::class, source: $row)->address->city; # London
```

`factory` names a public static method that builds the object of the row, as [FactoryMethod](#factorymethod) does.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;

final readonly class Stock
{
    private function __construct(public string $sku, public int $amount)
    {
    }

    public static function of(string $sku, int $amount): Stock
    {
        return $amount >= 0
            ? new Stock(sku: $sku, amount: $amount)
            : throw new DomainException('A stock cannot be negative.');
    }
}

$layout = Layout::from(paths: ['amount' => 'qty'], factory: 'of');
$mapper = Mapper::create()->withMapping(type: Stock::class, mapping: $layout);

$mapper->toObject(type: Stock::class, source: ['sku' => 'pear', 'qty' => 3])->amount; # 3

try {
    $mapper->toObject(type: Stock::class, source: ['sku' => 'pear', 'qty' => -3]);
} catch (DomainException $failure) {
    $failure->getMessage(); # A stock cannot be negative.
}
```

### JsonColumn

Marks a column that holds a JSON document, for a nested object, an array, or a collection. The document is decoded on
read and encoded on write, and a null stays null.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\JsonColumn;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;

final readonly class Dimensions
{
    public function __construct(public int $width, public int $height)
    {
    }
}

final readonly class Parcel
{
    public function __construct(public string $code, public ?Dimensions $size)
    {
    }
}

$mapper = Mapper::create()->withMapping(type: Parcel::class, mapping: Layout::from(paths: [
    'size' => new JsonColumn(column: 'size_json')
]));

$parcel = $mapper->toObject(type: Parcel::class, source: ['code' => 'p-1', 'size_json' => '{"width":3,"height":4}']);

$parcel->size->height;             # 4
$mapper->toArray(source: $parcel); # ['code' => 'p-1', 'size_json' => '{"width":3,"height":4}']
```

Raises `UnmappableSource`, with the name of the column, when the JSON is malformed.

### Transient

`#[Transient]` keeps a property out of every read and write. Use it for state that the object manages by itself, such as
a counter or a cache.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Transient;

final class Account
{
    #[Transient]
    private int $changes = 0;

    public function __construct(public readonly string $number, public readonly int $balance)
    {
    }

    public function changes(): int
    {
        return $this->changes;
    }
}

$mapper = Mapper::create();
$account = $mapper->toObject(type: Account::class, source: ['number' => 'ac-1', 'balance' => 500, 'changes' => 9]);

$account->changes();                # 0
$mapper->toArray(source: $account); # ['number' => 'ac-1', 'balance' => 500]
```

After a read, the property has the default it declares, or stays uninitialized when there is none. When the constructor
derives its value from the others, build the object through a [FactoryMethod](#factorymethod) or a [Factory](#factory).

### SnakeCase

The [NamingStrategy](#namingstrategy) that turns `placedAt` into `placed_at`. In a flat row, the column of
`mainCamera.serialNumber` is `main_camera_serial_number`.

It splits a name where a lowercase letter or a digit meets an uppercase one, so an acronym joins the word after it:
`htmlParser` becomes `html_parser`, and `HTMLParser` becomes `htmlparser`.

#### SnakeCase::create

Creates the strategy.

```php
SnakeCase::create()->toSourceKey(propertyName: 'placedAt'); # placed_at
```

### Identity

The [NamingStrategy](#namingstrategy) that keeps the names of the properties, so `placedAt` stays `placedAt`. It is the
default. In a flat row, the column of `mainCamera.serialNumber` is `mainCameraSerialNumber`.

#### Identity::create

Creates the strategy.

```php
Identity::create()->derivedColumn(segments: ['mainCamera', 'serialNumber']); # mainCameraSerialNumber
```

### NamingStrategy

The interface of [SnakeCase](#snakecase) and [Identity](#identity). Implement it for another convention.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\NamingStrategy;

final readonly class KebabCase implements NamingStrategy
{
    public function toSourceKey(string $propertyName): string
    {
        return strtolower(preg_replace('/([a-z])([A-Z])/', '$1-$2', $propertyName));
    }

    public function derivedColumn(array $segments): string
    {
        return implode('-', array_map($this->toSourceKey(...), $segments));
    }
}

final readonly class Customer
{
    public function __construct(public string $firstName, public string $lastName)
    {
    }
}

$mapper = Mapper::create()->withNaming(namingStrategy: new KebabCase());

$customer = $mapper->toObject(type: Customer::class, source: ['first-name' => 'Ada', 'last-name' => 'Lovelace']);

$mapper->toArray(source: $customer); # ['first-name' => 'Ada', 'last-name' => 'Lovelace']
```

#### NamingStrategy::toSourceKey

Returns the key of a property in the source and in the output.

```php
new KebabCase()->toSourceKey(propertyName: 'firstName'); # first-name
```

#### NamingStrategy::derivedColumn

Returns the column of a flat row for the names of a nested path, from the outermost to the innermost.

```php
$segments = ['mainCamera', 'serialNumber'];
new KebabCase()->derivedColumn(segments: $segments);     # main-camera-serial-number
SnakeCase::create()->derivedColumn(segments: $segments); # main_camera_serial_number
```

### Mapping

The interface of a rule. Implement it when no other mapping fits.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Mapping;
use TinyBlocks\Mapper\MappingContext;

final readonly class Period
{
    public function __construct(public DateTimeImmutable $start, public DateTimeImmutable $end)
    {
    }
}

final readonly class Season
{
    public function __construct(public string $name, public Period $period)
    {
    }
}

final readonly class PeriodMapping implements Mapping
{
    public function read(mixed $source, MappingContext $context): object
    {
        [$start, $end] = explode('/', $source);

        return new Period(
            start: $context->read(type: DateTimeImmutable::class, source: [$start]),
            end: $context->read(type: DateTimeImmutable::class, source: [$end])
        );
    }

    public function write(object $subject, MappingContext $context): mixed
    {
        return implode('/', [$context->write(value: $subject->start), $context->write(value: $subject->end)]);
    }
}

$mapper = Mapper::create()->withMapping(type: Period::class, mapping: new PeriodMapping());

$season = $mapper->toObject(type: Season::class, source: ['name' => 'Summer', 'period' => '2026-01-01Z/2026-02-01Z']);

$mapper->toArray(source: $season);
# ['name' => 'Summer', 'period' => '2026-01-01T00:00:00+00:00/2026-02-01T00:00:00+00:00']
```

#### Mapping::read

Receives the source as it comes, and returns the object.

```php
$mapper = Mapper::create()->withMapping(type: Period::class, mapping: new PeriodMapping());
$period = $mapper->toObject(type: Period::class, source: '2026-01-01Z/2026-02-01Z');
$period->end->format('Y-m-d'); # 2026-02-01
```

#### Mapping::write

Receives the object, and returns a scalar or an array.

```php
$mapper = Mapper::create()->withMapping(type: Period::class, mapping: new PeriodMapping());
$period = new Period(start: new DateTimeImmutable('2026-01-01Z'), end: new DateTimeImmutable('2026-02-01Z'));
$mapper->toArray(source: $period); # ['2026-01-01T00:00:00+00:00/2026-02-01T00:00:00+00:00']
```

### MappingContext

Gives a [Mapping](#mapping) the configuration of the mapper that called it. The example of [Mapping](#mapping) uses it.

#### MappingContext::read

Returns a nested object. It takes what [Mapper::toObject](#mappertoobject) takes. A value alone goes in a list.

```php
$total = $context->read(type: Money::class, source: ['cents' => 500, 'currency' => 'BRL']);
$total->currency;                                       # Currency::BRL
$context->read(type: Currency::class, source: ['USD']); # Currency::USD
```

#### MappingContext::write

Returns the written form of any value, with the [Configuration](#configuration) of the call.

```php
$context->write(value: $order->total); # ['cents' => 500, 'currency' => 'BRL']
$context->write(value: Currency::USD); # USD
```

#### MappingContext::naming

Returns the active [NamingStrategy](#namingstrategy).

```php
$context->naming()->toSourceKey(propertyName: 'placedAt'); # placed_at
```

### Serializer

The interface of the writes of [Mapper](#mapper-1): `toArray`, `toJson`, `toArrayOrNull`, and `toJsonOrNull`. A service
that only writes can depend on it, instead of on `Mapper`.

### Deserializer

The interface of the reads of [Mapper](#mapper-1): `toObject`, `toObjectOrNull`, and `toProperties`. A service that only
reads can depend on it, instead of on `Mapper`.

### Mappable

An interface for a DTO that is mapped without a mapper at hand. [MappableBehavior](#mappablebehavior) implements it.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Mappable;
use TinyBlocks\Mapper\MappableBehavior;

final readonly class Contact implements Mappable
{
    use MappableBehavior;

    public function __construct(public string $name, public ?string $phone = null)
    {
    }
}

$contact = Contact::buildFrom(source: '{"name":"Ada"}');

$contact->toArray();                                                        # ['name' => 'Ada', 'phone' => null]
$contact->toJson(configuration: Configuration::default()->omittingNulls()); # {"name":"Ada"}
```

It joins two interfaces that can be used apart, [Serializable](#serializable) and [Deserializable](#deserializable).

### MappableBehavior

The trait that gives a [Mappable](#mappable) class its methods.

They use the names of the properties as keys and know no registered mapping. To apply a naming strategy or a mapping,
pass the object to a configured [Mapper](#mapper-1).

They keep the shape of a class with a single property, which a [Mapper](#mapper-1) writes as the value alone.

They read and write the properties one by one, without [ScalarCodec](#scalarcodec) or `createFrom`. Use a
[Mapper](#mapper-1) for a class that has them.

#### MappableBehavior::buildFrom

Builds the object from an array, a JSON text, or any iterable.

```php
Contact::buildFrom(source: ['name' => 'Ada', 'phone' => '555-0100'])->phone; # 555-0100
```

#### MappableBehavior::toArray

Returns the object as an array. It accepts a [Configuration](#configuration).

```php
$configuration = Configuration::default()->omittingNulls();
new Contact(name: 'Ada')->toArray(configuration: $configuration); # ['name' => 'Ada']
```

#### MappableBehavior::toJson

Returns the object as JSON. It accepts a [Configuration](#configuration).

```php
new Contact(name: 'Ada')->toJson(); # {"name":"Ada","phone":null}
```

### Serializable

The interface of a type that writes itself. [Mappable](#mappable) and [IterableMappable](#iterablemappable) extend it.

#### Serializable::toArray

Returns the object as an array.

```php
$refunds = Refunds::createFrom(elements: [new Refund(reference: 'r-1', cents: 100)]);
$refunds->toArray(); # [['reference' => 'r-1', 'cents' => 100]]
```

#### Serializable::toJson

Returns the object as JSON.

```php
$contact = new Contact(name: 'Ada', phone: '555-0100');
$contact->toJson(); # {"name":"Ada","phone":"555-0100"}
```

### Deserializable

The interface of a type that builds itself. [Mappable](#mappable) extends it.

#### Deserializable::buildFrom

Returns an instance built from an array, a JSON text, or any iterable.

```php
$contact = Contact::buildFrom(source: '{"name":"Ada"}');
$contact->phone; # null
```

### JsonBehavior

A trait that implements `JsonSerializable` for a type that writes its own JSON. `json_encode` then writes the same form,
also when the object is inside another one.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\JsonBehavior;

final readonly class Sku implements JsonSerializable
{
    use JsonBehavior;

    public function __construct(private int $number)
    {
    }

    public function toJson(): string
    {
        return (string)$this->number;
    }
}

json_encode(['sku' => new Sku(number: 42)]); # {"sku":42}
```

#### JsonBehavior::toJson

The method that your class writes. It returns the object as JSON.

```php
new Sku(number: 42)->toJson(); # 42
```

### KeyPreservation

An enum for a method of your own that offers the choice of
[Configuration::discardingKeys](#configurationdiscardingkeys).

| Case       | Value      | The keys  |
|------------|------------|-----------|
| `PRESERVE` | `preserve` | Stay.     |
| `DISCARD`  | `discard`  | Are lost. |

#### KeyPreservation::shouldPreserveKeys

Tells whether the case is `PRESERVE`.

```php
KeyPreservation::DISCARD->shouldPreserveKeys(); # false
```

### NullPreservation

An enum for a method of your own that offers the choice of [Configuration::omittingNulls](#configurationomittingnulls).

| Case   | Value  | The null properties |
|--------|--------|---------------------|
| `KEEP` | `keep` | Stay.               |
| `OMIT` | `omit` | Are left out.       |

#### NullPreservation::shouldOmitNulls

Tells whether the case is `OMIT`.

```php
NullPreservation::OMIT->shouldOmitNulls(); # true
```

## FAQ

### 01. Why is an object with one property written as its value alone?

An object with one property that comes down to a scalar, an enum, a date, or an array is a value with a name, such as an
`Email`. It is written as that value, and is read from it. The rule goes through nested objects of one property.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;

final readonly class Email
{
    public function __construct(public string $value)
    {
    }
}

final readonly class User
{
    public function __construct(public string $name, public Email $email)
    {
    }
}

$mapper = Mapper::create();
$user = $mapper->toObject(type: User::class, source: ['name' => 'Ada', 'email' => 'ada@example.com']);

$mapper->toArray(source: $user);        # ['name' => 'Ada', 'email' => 'ada@example.com']
$mapper->toArray(source: $user->email); # ['ada@example.com']

$mapper->toObject(type: Email::class, source: ['ada@example.com'])->value;            # ada@example.com
$mapper->toObject(type: Email::class, source: ['value' => 'ada@example.com'])->value; # ada@example.com
```

Inside another object, the object is read from its value. Given to `toObject`, it is read from a list that holds only
the value. Both accept an array with the name of the property.

A source without the value, such as an array with a misspelled key, takes the default of the property, or raises
`UnmappableSource` when there is none.

When the property holds an array, the whole source is its value, so **a map with a misspelled key becomes the value**. A
map that has the name of the property as a key is read by that key, and its other keys are ignored. Use
[Mapper::rejectingMissingKeys](#mapperrejectingmissingkeys) or
[Mapper::rejectingUnknownKeys](#mapperrejectingunknownkeys) to refuse a map without the name, even one that the mapper
wrote, or [Structured](#structured) to write the name always.

A list with one element is refused by `toObject` when it has two readings: any single value for a property that accepts
both a scalar and an array, as `mixed` does, and `[null]` for a nullable array. Use the name of the property.

An object whose single property is a collection, or an object with several properties, keeps its shape.

### 02. Which rule applies when a type has more than one?

The first one that the type has, in this order:

1. A mapping registered with [Mapper::withMapping](#mapperwithmapping).
2. [ScalarCodec](#scalarcodec).
3. [IterableMappable](#iterablemappable).
4. [Factory](#factory).
5. The value of a [single-property object](#01-why-is-an-object-with-one-property-written-as-its-value-alone).
6. The properties one by one.

### 03. Should a rule be registered or declared in the class?

[FactoryMethod](#factorymethod) and [Codec](#codec) are registered in the mapper, and the class does not know the
library. Choose them for domain classes, or when two mappers need different rules. [Factory](#factory) and
[ScalarCodec](#scalarcodec) are part of the class, so no mapper can forget them. Choose them when a missing registration
would let invalid data in.

### 04. When should an object be built through a factory, and when through a codec?

Choose a factory when the source has the properties of the object and a rule must run on them. Choose a codec when the
source is one scalar that the object writes in a form of its own.

## License

**Mapper** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
