# Mapper

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/mapper/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Mapping an object](#mapping-an-object)
    + [Validating through a factory](#validating-through-a-factory)
    + [Requiring and restricting keys](#requiring-and-restricting-keys)
    + [Naming the source keys](#naming-the-source-keys)
    + [Configuring the output](#configuring-the-output)
    + [Ignoring a property](#ignoring-a-property)
    + [Single-property objects](#single-property-objects)
    + [Custom scalar forms](#custom-scalar-forms)
        - [Codec](#codec)
        - [ScalarCodec](#scalarcodec)
    + [Polymorphic types](#polymorphic-types)
    + [Typed collections](#typed-collections)
    + [Flat database rows](#flat-database-rows)
        - [Renamed and JSON columns](#renamed-and-json-columns)
    + [Objects that map themselves](#objects-that-map-themselves)
    + [Writing a mapping](#writing-a-mapping)
    + [Handling failures](#handling-failures)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

Maps PHP objects to and from arrays, JSON, and iterables. It handles nested objects, enums, dates, value objects, and
typed collections, and it reads and writes flat database rows. The mapped classes need no interface, trait, or
attribute of the library.

**The mapper does not call the constructor of the target.** It fills the properties through reflection, so a rule
written in a constructor does not run. For data that comes from outside, such as an HTTP request, register a
[factory](#validating-through-a-factory) for each type that guards a rule.

## Installation

```bash
composer require tiny-blocks/mapper
```

## How to use

### Mapping an object

`Mapper::create()` returns an immutable mapper. `toObject` builds an object from an array, a JSON object, or any
iterable, and `toArray` and `toJson` write it back.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;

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
    public function __construct(public string $id, public Money $total, public DateTimeImmutable $placedAt)
    {
    }
}

$mapper = Mapper::create();

$order = $mapper->toObject(type: Order::class, source: [
    'id'       => 'ord-1',
    'total'    => ['cents' => 500, 'currency' => 'BRL'],
    'placedAt' => '2026-01-01T10:00:00+00:00'
]);

$order->total->currency; # Currency::BRL
$mapper->toJson(source: $order);
# {"id":"ord-1","total":{"cents":500,"currency":"BRL"},"placedAt":"2026-01-01T10:00:00+00:00"}
```

Backed enums are written as their value, pure enums as their case name, and dates as ISO 8601 text in seconds.

A service can depend on `Serializer` or `Deserializer`, the two interfaces that `Mapper` implements.

| Interface      | Methods                                              |
|----------------|------------------------------------------------------|
| `Serializer`   | `toArray`, `toJson`, `toArrayOrNull`, `toJsonOrNull` |
| `Deserializer` | `toObject`, `toObjectOrNull`, `toProperties`         |

The `OrNull` methods return `null` for a `null` source and behave like the others for the rest.

### Validating through a factory

`FactoryMethod` builds the object through one of its public static methods, so its rules run on every read, nested reads
included.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\Mapper;

final readonly class Money
{
    private function __construct(public int $cents, public string $currency)
    {
    }

    public static function of(int $cents, string $currency): Money
    {
        if ($cents < 0) {
            throw new DomainException('Money cannot be negative.');
        }

        return new Money(cents: $cents, currency: strtoupper($currency));
    }
}

$mapper = Mapper::create()->withMapping(type: Money::class, mapping: FactoryMethod::using(method: 'of'));

$money = $mapper->toObject(type: Money::class, source: ['cents' => 500, 'currency' => 'brl']);
$money->currency; # BRL

try {
    $mapper->toObject(type: Money::class, source: ['cents' => -1, 'currency' => 'brl']);
} catch (DomainException $failure) {
    $failure->getMessage(); # Money cannot be negative.
}
```

* The parameters of the factory must have the names of the properties.
* A factory with several parameters needs an array. When the type is the one passed to `toObject`, decode a JSON source
  first.
* A factory with one parameter receives the whole source value. Pass the value alone, as in `'ada@example.com'`, and not
  an array with the name of the property.
* Writing does not use the factory. The properties are written as in any other object.

### Requiring and restricting keys

A key that is absent takes the default of the constructor parameter or of the property. A key that is present with null
does not. Without a default, the property stays uninitialized, and PHP raises an `Error` when it is read. Keys that
match no property are ignored. A missing key and an unknown one can both be refused.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Mapper;

final readonly class Subscription
{
    public function __construct(public string $plan, public int $seats = 5)
    {
    }
}

$mapper = Mapper::create()->rejectingMissingKeys()->rejectingUnknownKeys();

$mapper->toObject(type: Subscription::class, source: ['plan' => 'pro'])->seats; # 5

try {
    $mapper->toObject(type: Subscription::class, source: ['seats' => 9]);
} catch (UnmappableSource $failure) {
    $failure->getMessage(); # Missing source key "plan" while mapping Subscription.
}

try {
    $mapper->toObject(type: Subscription::class, source: ['plan' => 'pro', 'admin' => true]);
} catch (UnexpectedKey $failure) {
    $failure->getMessage(); # Unknown source key "admin" while mapping Subscription.
}
```

### Naming the source keys

By default, source keys have the names of the properties, which is what the `Identity` strategy does. `SnakeCase` reads
and writes `snake_case` keys.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\SnakeCase;

final readonly class Customer
{
    public function __construct(public string $firstName, public string $lastName)
    {
    }
}

$mapper = Mapper::create()->withNaming(namingStrategy: SnakeCase::create());

$customer = $mapper->toObject(type: Customer::class, source: ['first_name' => 'Ada', 'last_name' => 'Lovelace']);

$mapper->toArray(source: $customer); # {"first_name":"Ada","last_name":"Lovelace"}
```

For another convention, implement `NamingStrategy`: `toSourceKey` turns a property name into its key, and
`derivedColumn` joins the property names of a nested path into a column of a
[flat row](#flat-database-rows).

### Configuring the output

`Configuration` changes one call of `toArray` or `toJson`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Mapper;

final readonly class Profile
{
    public function __construct(public string $name, public ?string $title, public string $password)
    {
    }
}

$configuration = Configuration::default()->omitting('password')->omittingNulls();

$profile = new Profile(name: 'Alice', title: null, password: 'secret');

Mapper::create()->toArray(source: $profile, configuration: $configuration); # {"name":"Alice"}
```

| Option                     | Effect                                                                   |
|----------------------------|--------------------------------------------------------------------------|
| `omitting(...)`            | Leaves out the named properties at every depth, nested objects included. |
| `omittingNulls()`          | Leaves out every object property that is null, at every depth.           |
| `discardingKeys()`         | Writes arrays and collections as lists, without their keys.              |
| `preservingMicroseconds()` | Writes dates with microseconds.                                          |

### Ignoring a property

`#[Transient]` keeps a property out of every read and write. Use it for state that the object manages by itself.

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
$mapper->toArray(source: $account); # {"number":"ac-1","balance":500}
```

Give the property a default, or build the object through a [factory](#validating-through-a-factory). Otherwise it stays
uninitialized after a read.

### Single-property objects

An object with one property that comes down to a scalar, an enum, or a date is written as that value alone, and is read
from it when nested. `Structured` keeps the object shape.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Structured;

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

$mapper->toArray(source: $user);        # {"name":"Ada","email":"ada@example.com"}
$mapper->toArray(source: $user->email); # ["ada@example.com"]

$structured = $mapper->withMapping(type: Email::class, mapping: Structured::create());

$structured->toArray(source: $user); # {"name":"Ada","email":{"value":"ada@example.com"}}
```

An object whose single property is a collection, or an object with several properties, keeps its shape. The bare value
is read only inside another object. When `toObject` builds `Email` itself, the source needs the property name, as in
`['value' => 'ada@example.com']`.

### Custom scalar forms

Some objects have a text or a number that represents them, different from their properties. Both options below convert
the object to that scalar on write and from it on read.

#### Codec

`Codec` takes two closures, so the class stays free of the library.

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

$mapper->toArray(source: $booking); # {"room":"101","checkIn":"2026-05-23"}
```

#### ScalarCodec

`#[ScalarCodec]` names the methods of the class that convert it, so no mapping has to be registered. Repeat it to read
from more than one scalar type.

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
    public function __construct(public Version $version)
    {
    }
}

$release = Mapper::create()->toObject(type: Release::class, source: ['version' => 7]);

$release->version->toLabel();                # v7
Mapper::create()->toArray(source: $release); # ["v7"]
```

A read uses the attribute whose `decode` parameter accepts the type of the source. A write uses the first attribute.

### Polymorphic types

`Subtype` picks the concrete class by the value of a field, and writes that field back. The values are the class names
in `snake_case`, or in the convention passed as `naming`.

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

$mapper = Mapper::create()->withMapping(
    type: PaymentMethod::class,
    mapping: Subtype::by(field: 'type', types: [BankSlip::class, CreditCard::class])
);

$method = $mapper->toObject(type: PaymentMethod::class, source: ['type' => 'credit_card', 'token' => 'tok-1']);

$method::class;                    # CreditCard
$mapper->toArray(source: $method); # {"token":"tok-1","type":"credit_card"}
```

A value that matches no class, or a source without the field, raises `UnknownSubtype`. Pass a closure as `default` to
return another object instead.

### Typed collections

A collection implements `IterableMappable`, and `#[ElementType]` names the class of its elements. Without the attribute,
the elements are kept as they come. [tiny-blocks/collection](https://github.com/tiny-blocks/collection) has the
interface implemented, so a class that extends its `Collection` needs only the attribute.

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

foreach ($refunds as $refund) {
    $refund->reference; # r-1
}

$refunds->toArray(); # [{"reference":"r-1","cents":100}]
```

### Flat database rows

`Layout` maps a flat row to a nested object. The column of a nested property is the path to it, joined by the naming
strategy, so `mainCamera.serialNumber` is `main_camera_serial_number` in `SnakeCase`.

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

$studio = $mapper->toObject(type: Studio::class, source: [
    'name'                      => 'North',
    'main_camera_serial_number' => 'sn-1',
    'main_camera_shot_count'    => 7
]);

$studio->mainCamera->shotCount;    # 7
$mapper->toArray(source: $studio); # {"name":"North","main_camera_serial_number":"sn-1","main_camera_shot_count":7}
```

A nested object that allows null is read as null when all of its columns are null or absent, as in a `LEFT JOIN` without
a match.

#### Renamed and JSON columns

`paths` declares only the columns that do not follow the convention. Each key is the path of a property. The value is
the name of its column, or a `JsonColumn` when the column holds a JSON document.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\JsonColumn;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;

final readonly class Address
{
    public function __construct(public string $city, public string $street)
    {
    }
}

final readonly class Customer
{
    public function __construct(public string $name, public Address $address)
    {
    }
}

$row = ['full_name' => 'Ada', 'address_json' => '{"city":"London","street":"Baker Street"}'];

$mapper = Mapper::create()->withMapping(type: Customer::class, mapping: Layout::from(paths: [
    'name'    => 'full_name',
    'address' => new JsonColumn(column: 'address_json')
]));

$customer = $mapper->toObject(type: Customer::class, source: $row);

$customer->address->city;                    # London
$mapper->toArray(source: $customer) === $row; # true

$mapper->toProperties(type: Customer::class, paths: ['name' => 'full_name'], source: ['full_name' => 'Ada']);
# {"name":"Ada"}
```

* Pass `factory: 'of'` to `Layout::from` to build the object through its static method, as `FactoryMethod` does.
* A type that contains itself has no fixed list of columns and raises `RecursiveLayout`. Declare the repeated path,
  usually with a `JsonColumn`.
* `toProperties` returns the values of the row by property name without building the object, for a row that has only
  part of the columns. Properties with no column in the row are left out, and scalars are not converted.

### Objects that map themselves

`Mappable` with the `MappableBehavior` trait gives a class its own `buildFrom`, `toArray`, and `toJson`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mappable;
use TinyBlocks\Mapper\MappableBehavior;

final readonly class Address implements Mappable
{
    use MappableBehavior;

    public function __construct(public string $city, public string $street)
    {
    }
}

$address = Address::buildFrom(source: ['city' => 'London', 'street' => 'Baker Street']);

$address->toJson(); # {"city":"London","street":"Baker Street"}
```

These methods use the names of the properties as keys and know no registered mapping. To apply a naming strategy or a
mapping, pass the object to a configured `Mapper`. `Mappable` joins two interfaces that can be used apart:
`Serializable` for `toArray` and `toJson`, and `Deserializable` for `buildFrom`.

### Writing a mapping

Implement `Mapping` when none of the mappings above fits. The `MappingContext` reads and writes the nested values with
the configuration of the mapper.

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

final readonly class PeriodMapping implements Mapping
{
    public function read(mixed $source, MappingContext $context): object
    {
        [$start, $end] = explode('/', $source);

        return new Period(
            start: $context->read(type: DateTimeImmutable::class, source: $start),
            end: $context->read(type: DateTimeImmutable::class, source: $end)
        );
    }

    public function write(object $subject, MappingContext $context): mixed
    {
        return implode('/', [$context->write(value: $subject->start), $context->write(value: $subject->end)]);
    }
}

$mapper = Mapper::create()->withMapping(type: Period::class, mapping: new PeriodMapping());

$period = new Period(start: new DateTimeImmutable('2026-01-01Z'), end: new DateTimeImmutable('2026-02-01Z'));

$mapper->toArray(source: $period); # ["2026-01-01T00:00:00+00:00/2026-02-01T00:00:00+00:00"]
```

`MappingContext::naming()` returns the active naming strategy.

### Handling failures

The exceptions are in `TinyBlocks\Mapper\Exceptions`. An exception raised by a factory, by a codec, or by your own
mapping reaches the caller unchanged, except a native `TypeError` or `ValueError`, which becomes `UnmappableSource`.

| Exception            | Raised when                                                                         |
|----------------------|-------------------------------------------------------------------------------------|
| `UnmappableSource`   | A value does not fit its type, the JSON is malformed, or a required key is missing. |
| `UnexpectedKey`      | A key matches no property and the mapper has `rejectingUnknownKeys()`.              |
| `UnknownSubtype`     | A `Subtype` value matches no class and there is no `default`.                       |
| `InvalidSubtypeCase` | A `Subtype` has two classes with the same value, or a class of another hierarchy.   |
| `RecursiveLayout`    | A type of a `Layout` contains itself and the repeated path has no column.           |

The messages contain types and received values. Log them, and do not return them in the response of an API.

A scalar is converted only when nothing is lost, so `'42'` becomes the integer 42. These values are refused:

* A number with a fraction, such as `12.7`, for an integer.
* Text for a boolean other than `1`, `true`, `on`, `yes`, `0`, `false`, `off`, `no`, or the empty text.
* An empty date, or a date that does not exist, such as `2024-02-31`.

## FAQ

### 01. Which rule applies when a type has more than one?

A mapping registered with `withMapping` always wins. After it come the attributes and interfaces of the type, such as
`#[ScalarCodec]` and `IterableMappable`, then the single value of a single-property object, and then the properties one
by one.

### 02. How does the mapper read an integer that is too large for PHP?

In a JSON source, it is read as text, so an identifier keeps all of its digits. Declare the property as `string`.

## License

**Mapper** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
