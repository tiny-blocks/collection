# Collection

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/collection/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Creating a collection](#creating-a-collection)
    + [Declaring a typed collection](#declaring-a-typed-collection)
    + [Adding and removing elements](#adding-and-removing-elements)
    + [Filtering, sorting, and slicing](#filtering-sorting-and-slicing)
    + [Transforming elements](#transforming-elements)
    + [Reading elements](#reading-elements)
    + [Aggregating elements](#aggregating-elements)
    + [Comparing elements and collections](#comparing-elements-and-collections)
    + [Converting to array and JSON](#converting-to-array-and-json)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

Gives arrays, iterators, and generators one immutable and fluent collection API, with operations to filter, sort,
transform, group, compare, and serialize elements. A collection is eager, for data that is read many times, or lazy, for
data that is streamed.

Extend `Collection` to give a list of domain objects its own type and methods. The conversion of the elements to and
from arrays and JSON is done by [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper).

## Installation

```bash
composer require tiny-blocks/collection
```

## How to use

### Creating a collection

`Collection` implements the `Collectible` interface. Every operation that changes the elements returns a new collection
and leaves the original as it is, so calls can be chained.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Collection\Collection;
use TinyBlocks\Collection\KeyPreservation;
use TinyBlocks\Collection\Order;

$collection = Collection::createFrom(elements: [3, 1, 5, 4, 2])
    ->add(6, 7)
    ->filter(predicates: static fn(int $value): bool => $value > 3)
    ->sort(order: Order::ASCENDING_VALUE)
    ->map(transformations: static fn(int $value): int => $value * 2);

$collection->toArray(keyPreservation: KeyPreservation::DISCARD); # [8,10,12,14]
```

An eager collection copies the source into memory and keeps the result of the operations after the first read. A lazy
collection reads the source and runs the operations again each time it is read.

| Method                            | Evaluation | Source                                                       |
|-----------------------------------|------------|--------------------------------------------------------------|
| `createFrom(elements:)`           | Eager      | Any iterable.                                                |
| `createFromEmpty()`               | Eager      | No elements.                                                 |
| `createFromClosure(factory:)`     | Eager      | A closure that returns an iterable, called once at creation. |
| `createLazyFrom(elements:)`       | Lazy       | Any iterable. A generator can be read only once.             |
| `createLazyFromEmpty()`           | Lazy       | No elements.                                                 |
| `createLazyFromClosure(factory:)` | Lazy       | A closure that returns an iterable, called on every read.    |

Use `createLazyFromClosure` to stream a generator that has to be read more than once.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Collection\Collection;

$numbers = Collection::createLazyFromClosure(factory: static function (): Generator {
    for ($number = 1; $number <= 1_000_000; $number++) {
        yield $number;
    }
});

$numbers->first(); # 1
$numbers->count(); # 1000000
```

### Declaring a typed collection

Extend `Collection` to add the methods of the domain. `#[ElementType]` tells the mapper which class to build for each
element of a source. Without the attribute, the mapper keeps the elements as they come.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Collection\Collection;
use TinyBlocks\Mapper\ElementType;
use TinyBlocks\Mapper\Mapper;

final readonly class Invoice
{
    public function __construct(public string $id, public int $cents, public string $customer)
    {
    }
}

#[ElementType(Invoice::class)]
final class Invoices extends Collection
{
    public function totalInCents(): int
    {
        return $this->reduce(
            accumulator: static fn(int $total, Invoice $invoice): int => $total + $invoice->cents,
            initial: 0
        );
    }
}

$invoices = Mapper::create()->toObject(type: Invoices::class, source: [
    ['id' => 'INV-001', 'cents' => 10000, 'customer' => 'Alice'],
    ['id' => 'INV-002', 'cents' => 20000, 'customer' => 'Bob']
]);

$invoices->totalInCents(); # 30000
$invoices->first()->id;    # INV-001
```

The class of the elements is not checked. `Invoices::createFrom` accepts any element, and `map` or `groupBy` on
`Invoices` returns an `Invoices` with whatever the closure produced.

### Adding and removing elements

`add` and `remove` work with elements, `merge` with another collection, and `removeAll` with a condition.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Collection\Collection;

$collection = Collection::createFrom(elements: [1, 2, 3]);

$collection->add(4, 5)->toArray();                                         # [1,2,3,4,5]
$collection->merge(other: Collection::createFrom(elements: [3]))->count(); # 4
$collection->remove(element: 1)->contains(element: 1);                     # false
$collection->removeAll()->isEmpty();                                       # true
$collection->removeAll(static fn(int $value): bool => $value > 1)->count(); # 1
```

`remove` drops every occurrence of the element, by the rules in
[Comparing elements and collections](#comparing-elements-and-collections). `add` and `merge` renumber the keys, string
keys included.

### Filtering, sorting, and slicing

`filter` keeps the elements that satisfy all the predicates. Without a predicate, it drops the falsy values, such as
`null`, `false`, `0`, and `''`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Collection\Collection;
use TinyBlocks\Collection\Order;

$words = Collection::createFrom(elements: ['pear', '', 'fig', 'banana']);

$words->filter()->count();                                                  # 3
$words->filter(static fn(string $word): bool => strlen($word) > 3)->count(); # 2

$words->filter()->sort(order: Order::ASCENDING_VALUE)->first(); # banana

$words->filter()->sort(
    order: Order::ASCENDING_VALUE,
    comparator: static fn(string $left, string $right): int => strlen($left) <=> strlen($right)
)->first(); # fig

$words->slice(offset: 2, length: 1)->first(); # fig
```

| `Order`            | Sorts by                                             |
|--------------------|------------------------------------------------------|
| `ASCENDING_KEY`    | Key, ascending. The default. Ignores the comparator. |
| `DESCENDING_KEY`   | Key, descending. Ignores the comparator.             |
| `ASCENDING_VALUE`  | Value, ascending, through the comparator if given.   |
| `DESCENDING_VALUE` | Value, descending, through the comparator if given.  |

* Elements keep their keys in the three operations, and equal elements keep their order in `sort`.
* `sort` and `groupBy` hold all the elements in memory, even in a lazy collection.
* `slice` goes to the end when `length` is omitted or `-1`. A length below `-1` leaves out that many elements from the
  end, so `-2` leaves out the last two. A negative offset raises `NegativeSliceOffset`.

### Transforming elements

`map` changes each element, `flatten` opens nested iterables by one level, and `groupBy` collects the elements in arrays
under the key that the classifier returns.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Collection\Collection;

$stock = Collection::createFrom(elements: ['pear' => 3, 'fig' => 8]);

$stock->map(static fn(int $amount): int => $amount * 2)->toArray(); # {"pear":6,"fig":16}
$stock->map(static fn(int $amount, string $name): string => "$name: $amount")->first(); # pear: 3

Collection::createFrom(elements: [[1, 2], [3], 4])->flatten()->toArray(); # [1,2,3,4]

Collection::createFrom(elements: ['fig', 'pear', 'plum'])
    ->groupBy(classifier: static fn(string $word): string => $word[0])
    ->toArray(); # {"f":["fig"],"p":["pear","plum"]}
```

The closures of `map`, `filter`, and `each` receive the value and its key. Wrap a native function, such as `trim`, in a
closure, or the key is passed as its second argument.

### Reading elements

Iterate with `foreach` or read what you need directly.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Collection\Collection;

$prices = Collection::createFrom(elements: ['pear' => 30, 'fig' => 80, 'plum' => 50]);

$prices->getBy(index: 1);                                            # 80
$prices->getBy(index: 9, defaultValueIfNotFound: 0);                 # 0
$prices->findBy(static fn(int $price): bool => $price > 40);         # 80
$prices->elements();                                                 # {"pear":30,"fig":80,"plum":50}

$prices->each(actions: static function (int $price, string $name): void {
    printf("%s costs %d\n", $name, $price);
});
# pear costs 30
# fig costs 80
# plum costs 50
```

| Method                                   | Returns                                                                 |
|------------------------------------------|-------------------------------------------------------------------------|
| `count()`                                | The number of elements.                                                 |
| `isEmpty()`                              | `true` when there are no elements.                                      |
| `first(defaultValueIfNotFound:)`         | The first element, or the default, which is `null` when omitted.        |
| `last(defaultValueIfNotFound:)`          | The last element, or the default, which is `null` when omitted.         |
| `getBy(index:, defaultValueIfNotFound:)` | The element at a zero-based position, whatever its key, or the default. |
| `findBy(predicates:)`                    | The first element that satisfies any of the predicates, or `null`.      |
| `elements()`                             | A native array with the elements as they are, under their keys.         |
| `each(actions:)`                         | Nothing. Runs the actions on every element at once and ends the chain.  |

### Aggregating elements

`reduce` combines the elements into one value, and `joinToString` into one text.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Collection\Collection;

$collection = Collection::createFrom(elements: [10, 20, 30]);

$collection->reduce(accumulator: static fn(int $total, int $value): int => $total + $value, initial: 0); # 60
$collection->joinToString(separator: ', ');                                                              # 10, 20, 30
```

### Comparing elements and collections

`contains`, `remove`, and `equals` compare objects by their content, so two instances with the same values are equal.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Collection\Collection;

final readonly class PostalCode
{
    public function __construct(public string $value)
    {
    }
}

$codes = Collection::createFrom(elements: [new PostalCode(value: '00123')]);
$other = Collection::createFrom(elements: [new PostalCode(value: '00123')]);

$codes->contains(element: new PostalCode(value: '00123')); # true
$codes->contains(element: new PostalCode(value: '123'));   # false
$codes->equals(other: $other);                             # true
$codes->hashCode() === $other->hashCode();                 # true
```

The first rule that applies to the two elements decides:

| Elements                                         | Equal when                                               |
|--------------------------------------------------|----------------------------------------------------------|
| Scalars, `null`, and arrays                      | They are identical (`===`).                              |
| The same instance                                | Always.                                                  |
| Enums, and native objects that hide their state  | Only when they are the same instance.                    |
| Objects of the same class with a public `equals` | `equals` says so. A date class needs `hashCode` as well. |
| Dates                                            | They represent the same moment, in any timezone.         |
| Any other objects                                | They have the same class and equal properties.           |

* `equals` compares the elements in order. The keys and the class of the collections do not count.
* A subclass or an element that declares its own `equals` should declare `hashCode` as well.
* Do not store the result of `hashCode`. Its value is not guaranteed to be stable.

### Converting to array and JSON

`toArray` and `toJson` serialize the elements: an object becomes an array or a scalar, and a date becomes text. Use
`elements` to get the objects themselves.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Collection\Collection;
use TinyBlocks\Collection\KeyPreservation;

$dates = Collection::createFrom(elements: [new DateTimeImmutable('2026-01-01T00:00:00+00:00')]);
$dates->toArray(); # ["2026-01-01T00:00:00+00:00"]

$numbers = Collection::createFrom(elements: [1, 2, 3])->filter(static fn(int $value): bool => $value > 1);
$numbers->toJson();                                          # {"1":2,"2":3}
$numbers->toJson(keyPreservation: KeyPreservation::DISCARD); # [2,3]
```

Keys are kept by default, as with `KeyPreservation::PRESERVE`, so a collection that was filtered or sorted can become a
JSON object. Pass `KeyPreservation::DISCARD` to get a list. It reaches only the keys of the collection, not the ones
inside the elements.

## FAQ

### 01. When should a collection be lazy?

Use a lazy collection when the source is too large to hold in memory, or when only the first elements are needed, since
reading stops as soon as the answer is known. Use an eager one when the same collection is read several times, because a
lazy one repeats all the work on each read.

### 02. Why does the second read of a lazy collection fail?

It was created with `createLazyFrom` from a generator, and PHP can read a generator only once. Pass a closure that
creates the generator to `createLazyFromClosure`.

### 03. Why are elements missing when a generator uses `yield from`?

`yield from` keeps the keys of each list it reads, so keys repeat, and an array holds only the last element of each key.
Pass `iterator_to_array($generator, false)` to `createFrom`, or create a lazy collection and convert it with
`KeyPreservation::DISCARD`.

## License

**Collection** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
