# Collection

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/collection/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Creating](#creating)
        - [Eager collections](#eager-collections)
        - [Lazy collections](#lazy-collections)
        - [Typed collections](#typed-collections)
    + [Writing](#writing)
        - [add](#add)
        - [merge](#merge)
        - [remove](#remove)
        - [removeAll](#removeall)
    + [Filtering and ordering](#filtering-and-ordering)
        - [filter](#filter)
        - [distinct](#distinct)
        - [sort](#sort)
        - [slice](#slice)
    + [Transforming](#transforming)
        - [map](#map)
        - [flatten](#flatten)
        - [groupBy](#groupby)
        - [keyBy](#keyby)
        - [discardingKeys](#discardingkeys)
    + [Reading](#reading)
        - [count and isEmpty](#count-and-isempty)
        - [first and last](#first-and-last)
        - [lowest and highest](#lowest-and-highest)
        - [getBy](#getby)
        - [findBy](#findby)
        - [hasAny and hasOnly](#hasany-and-hasonly)
        - [elements](#elements)
        - [each](#each)
    + [Aggregating](#aggregating)
        - [reduce](#reduce)
        - [joinToString](#jointostring)
    + [Comparing](#comparing)
        - [contains](#contains)
        - [equals](#equals)
        - [hashCode](#hashcode)
    + [Converting](#converting)
        - [toArray](#toarray)
        - [toJson](#tojson)
        - [Building from rows](#building-from-rows)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

Gives arrays, iterators, and generators one immutable and fluent API to filter, sort, transform, group, compare, and
serialize elements. A collection is eager, for data that is read many times, or lazy, for data that is streamed.

Extend `Collection` to give a list of domain objects its own type and methods.

Documentation: [tiny-blocks.github.io/collection](https://tiny-blocks.github.io/collection/)

## Installation

```bash
composer require tiny-blocks/collection
```

## How to use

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

$collection->toArray(keyPreservation: KeyPreservation::DISCARD); # [8, 10, 12, 14]
```

The short examples below use the same imports.

### Creating

#### Eager collections

The source is copied into memory at creation. The operations run on the first read, and the result is kept for the next
ones. Use it for data that is read more than once.

| Method                        | Source                                                       |
|-------------------------------|--------------------------------------------------------------|
| `createFrom(elements:)`       | Any iterable.                                                |
| `createFromEmpty()`           | No elements.                                                 |
| `createFromClosure(factory:)` | A closure that returns an iterable, called once at creation. |

```php
Collection::createFrom(elements: ['pear', 'fig'])->count(); # 2
Collection::createFromEmpty()->add('pear')->count();        # 1
```

#### Lazy collections

The source is only referenced. Each read runs the operations again and holds one element at a time in memory. Use it for
data that is too large to hold, or when only the first elements matter.

| Method                            | Source                                                    |
|-----------------------------------|-----------------------------------------------------------|
| `createLazyFrom(elements:)`       | Any iterable.                                             |
| `createLazyFromEmpty()`           | No elements.                                              |
| `createLazyFromClosure(factory:)` | A closure that returns an iterable, called on every read. |

A generator, a `PDOStatement`, and a `NoRewindIterator` can be read only once. `isEmpty` and `first` lose no element. A
read after one that went past the first element raises `TinyBlocks\Collection\Exceptions\GeneratorAlreadyRead`.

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

For a query, pass a closure that runs it, so each read has all the rows.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Collection\Collection;

$connection = new PDO(dsn: 'sqlite::memory:');
$connection->exec("CREATE TABLE fruits AS SELECT 'pear' AS name UNION ALL SELECT 'fig'");

$fruits = Collection::createLazyFromClosure(
    factory: static fn(): PDOStatement => $connection->query('SELECT name FROM fruits', PDO::FETCH_COLUMN, 0)
);

$fruits->count();    # 2
$fruits->elements(); # ['pear', 'fig']
```

#### Typed collections

Extend `Collection` to name a list of domain objects and to give it methods of its own.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Collection\Collection;

final readonly class Invoice
{
    public function __construct(public int $cents, public string $customer)
    {
    }
}

/**
 * @extends Collection<Invoice>
 */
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

$invoices = Invoices::createFrom(elements: [
    new Invoice(cents: 10000, customer: 'Alice'),
    new Invoice(cents: 20000, customer: 'Bob')
]);

$invoices->totalInCents(); # 30000
```

The class of the elements is not checked, so `createFrom` accepts any element. Operations return the same type, so `map`
on `Invoices` gives an `Invoices` with whatever the closure returned.

Give the subclass methods only. Every operation returns a new collection, so a property of the subclass is not kept, and
a constructor of its own is not supported.

### Writing

`add` and `merge` renumber the keys from zero, text keys included, so no element replaces another. `remove` and
`removeAll` keep the keys of the elements that stay.

#### add

Appends one or more elements.

```php
Collection::createFrom(elements: [1, 2])->add(3, 4)->toArray(); # [1, 2, 3, 4]
```

#### merge

Appends the elements of another collection.

```php
$other = Collection::createFrom(elements: [3, 4]);
Collection::createFrom(elements: [1, 2])->merge(other: $other)->toArray(); # [1, 2, 3, 4]
```

#### remove

Removes every occurrence of an element. Objects are found by their content, by the rules of [contains](#contains).

```php
Collection::createFrom(elements: [1, 2, 1])->remove(element: 1)->count(); # 1
```

#### removeAll

Removes the elements that satisfy the predicate, which receives only the element. **Without a predicate, it removes all
of them.**

```php
$numbers = Collection::createFrom(elements: [1, 20, 30]);
$numbers->removeAll(predicate: static fn(int $value): bool => $value > 10)->count(); # 1
$numbers->removeAll()->count();                                                      # 0
```

### Filtering and ordering

Elements keep their keys in these operations. To get a list again, convert it with
[`KeyPreservation::DISCARD`](#toarray).

#### filter

Keeps the elements that satisfy all the predicates. Each predicate receives the element and its key.

```php
$words = Collection::createFrom(elements: ['pear', '', 'fig']);
$words->filter(static fn(string $word): bool => strlen($word) > 3)->count(); # 1
$words->filter()->count();                                                   # 2
```

Without a predicate, it drops the falsy values: `null`, `false`, `0`, `''`, `'0'`, and empty arrays.

#### distinct

Drops the repeated elements and keeps the first occurrence. Two elements are the same by the rules of
[contains](#contains).

```php
Collection::createFrom(elements: ['fig', 'pear', 'fig', 'plum'])->distinct()->toArray();
# [0 => 'fig', 1 => 'pear', 3 => 'plum']
```

#### sort

Orders the elements. Equal elements keep their order.

| `Order`            | Sorts by                                                                              |
|--------------------|---------------------------------------------------------------------------------------|
| `ASCENDING_KEY`    | Key. It is the default, and ignores the comparator.                                   |
| `DESCENDING_KEY`   | Key, from the last one. Ignores the comparator.                                       |
| `ASCENDING_VALUE`  | The comparator, or else the value of an enum, the `compareTo` of an object, or `<=>`. |
| `DESCENDING_VALUE` | The same, from the greatest one.                                                      |

```php
$words = Collection::createFrom(elements: ['pear', 'fig', 'banana']);
$words->sort(order: Order::ASCENDING_VALUE)->first(); # banana
```

Pass a `comparator` to decide how two elements compare:

```php
$byLength = static fn(string $left, string $right): int => strlen($left) <=> strlen($right);
Collection::createFrom(elements: ['pear', 'fig'])->sort(order: Order::ASCENDING_VALUE, comparator: $byLength)->first();
# fig
```

#### slice

Takes a segment from a zero-based position.

```php
$letters = Collection::createFrom(elements: ['a', 'b', 'c', 'd', 'e']);
$letters->slice(offset: 1, length: 2)->joinToString(separator: ''); # bc
$letters->slice(offset: 3)->joinToString(separator: '');            # de
```

| `length`         | Takes                                                         |
|------------------|---------------------------------------------------------------|
| Omitted, or `-1` | Every element from the position on.                           |
| Zero or more     | At most that number of elements.                              |
| `-2` or below    | Up to that many elements from the end. `-2` drops the last 2. |

Raises `TinyBlocks\Collection\Exceptions\NegativeSliceOffset` when `offset` is negative.

### Transforming

#### map

Replaces each element with what the closure returns. The keys stay. Several closures are applied in order. Each one
receives the element and its key.

```php
$stock = Collection::createFrom(elements: ['pear' => 3, 'fig' => 8]);
$stock->map(static fn(int $amount): int => $amount * 2)->toArray();                     # ['pear' => 6, 'fig' => 16]
$stock->map(static fn(int $amount, string $name): string => "$name: $amount")->first(); # pear: 3
```

Wrap a native function, such as `trim`, in a closure. Passed directly, it would receive the key as its second argument.

#### flatten

Opens nested iterables by exactly one level. An element that is not iterable stays as it is.

```php
Collection::createFrom(elements: [[1, 2], [3, [4]], 5])->flatten()->toArray(KeyPreservation::DISCARD);
# [1, 2, 3, [4], 5]
```

#### groupBy

Collects the elements in arrays, under the key that the classifier returns for each one.

```php
$words = Collection::createFrom(elements: ['fig', 'pear', 'plum']);
$words->groupBy(classifier: static fn(string $word): string => $word[0])->toArray();
# ['f' => ['fig'], 'p' => ['pear', 'plum']]
```

#### keyBy

Puts each element under the key that the classifier returns for it. When a key repeats, the last element stays. To keep
all of them, use [groupBy](#groupby).

```php
$words = Collection::createFrom(elements: ['fig', 'pear', 'plum']);
$words->keyBy(classifier: static fn(string $word): string => $word[0])->toArray(); # ['f' => 'fig', 'p' => 'plum']
```

#### discardingKeys

Numbers the elements from zero, so a collection inside an event or a response is written as a JSON list after it was
filtered, sorted, or had elements removed.

```php
$prices = Collection::createFrom(elements: [5, 20, 30])->filter(static fn(int $price): bool => $price > 10);
json_encode(['prices' => $prices]);                   # {"prices":{"1":20,"2":30}}
json_encode(['prices' => $prices->discardingKeys()]); # {"prices":[20,30]}
```

### Reading

A read runs the pending operations. A collection can also be read with `foreach`.

#### count and isEmpty

`count` gives the number of elements, and `isEmpty` tells whether there are none. In a lazy collection, prefer `isEmpty`
to `count() === 0`, since it stops at the first element.

```php
Collection::createFrom(elements: [1, 2, 3])->count(); # 3
Collection::createFromEmpty()->isEmpty();             # true
```

#### first and last

Return the first and the last element, or the default when the collection is empty. The default is `null` when omitted.

```php
Collection::createFrom(elements: [1, 2, 3])->first();              # 1
Collection::createFrom(elements: [1, 2, 3])->last();               # 3
Collection::createFromEmpty()->first(defaultValueIfNotFound: 'x'); # x
```

#### lowest and highest

Return the lowest and the highest element, or the default when the collection is empty. The default is `null` when
omitted. Elements are compared as in [sort](#sort), and a comparator is accepted too. Among equal ones, it is the first.

```php
$byLength = static fn(string $left, string $right): int => strlen($left) <=> strlen($right);
$words = Collection::createFrom(elements: ['pear', 'fig', 'banana']);
$words->lowest();                                                  # banana
$words->lowest(comparator: $byLength);                             # fig
$words->highest(comparator: $byLength);                            # banana
Collection::createFromEmpty()->highest(defaultValueIfNotFound: 0); # 0
```

#### getBy

Returns the element at a zero-based position, whatever its key, or the default when there is none.

```php
$prices = Collection::createFrom(elements: ['pear' => 30, 'fig' => 80]);
$prices->getBy(index: 1);                            # 80
$prices->getBy(index: 9, defaultValueIfNotFound: 0); # 0
```

#### findBy

Returns the first element that satisfies **any** of the predicates, or `null`. The predicates receive only
the element. In [filter](#filter), all of them must hold, and they also receive the key.

```php
$prices = Collection::createFrom(elements: ['pear' => 30, 'fig' => 80]);
$prices->findBy(static fn(int $price): bool => $price > 40); # 80
```

#### hasAny and hasOnly

Tell whether one element, or every element, satisfies the predicate, which receives only the element. In an empty
collection `hasAny` is `false` and `hasOnly` is `true`.

```php
$prices = Collection::createFrom(elements: ['pear' => 30, 'fig' => 80]);
$prices->hasAny(predicate: static fn(int $price): bool => $price > 40);  # true
$prices->hasOnly(predicate: static fn(int $price): bool => $price > 40); # false
```

#### elements

Returns a native array with the elements as they are, under their keys. Objects stay objects, while
[toArray](#toarray) serializes them.

```php
Collection::createFrom(elements: [new DateTimeImmutable('2026-01-01')])->elements(); # [DateTimeImmutable]
```

#### each

Runs one or more actions on every element, at once. It returns nothing, so it ends the chain.

```php
$print = static fn(int $price, string $name): int => printf("%s costs %d\n", $name, $price);
Collection::createFrom(elements: ['pear' => 30, 'fig' => 80])->each(actions: $print);
# pear costs 30
# fig costs 80
```

### Aggregating

#### reduce

Combines the elements into one value, starting from `initial`.

```php
$sum = static fn(int $total, int $value): int => $total + $value;
Collection::createFrom(elements: [10, 20, 30])->reduce(accumulator: $sum, initial: 0); # 60
```

#### joinToString

Joins the elements into a text with a separator.

```php
Collection::createFrom(elements: ['a', 'b', 'c'])->joinToString(separator: ', '); # a, b, c
```

### Comparing

#### contains

Tells whether an element is in the collection. Objects are compared by their content.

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

$codes->contains(element: new PostalCode(value: '00123')); # true
$codes->contains(element: new PostalCode(value: '123'));   # false
```

`contains`, `remove`, and `equals` share these rules. The first one that applies to the two elements decides:

| Elements                                         | Equal when                                               |
|--------------------------------------------------|----------------------------------------------------------|
| Scalars, `null`, and arrays                      | They are identical (`===`).                              |
| The same instance                                | Always.                                                  |
| Enums, and native objects that hide their state  | Only when they are the same instance.                    |
| Objects of the same class with a public `equals` | `equals` says so. A date class needs `hashCode` as well. |
| Dates                                            | They represent the same moment, in any timezone.         |
| Any other objects                                | They have the same class and equal properties.           |

#### equals

Tells whether two collections have equal elements in the same order. The keys and the class of the collections do not
count.

```php
$other = Collection::createLazyFrom(elements: ['x' => 1, 'y' => 2]);
Collection::createFrom(elements: [1, 2])->equals(other: $other); # true
```

#### hashCode

Returns a hash of the elements in order. Equal collections have the same hash, which makes a collection comparable
inside a [value object](https://github.com/tiny-blocks/value-object).

```php
$other = Collection::createLazyFrom(elements: [1, 2]);
Collection::createFrom(elements: [1, 2])->hashCode() === $other->hashCode(); # true
```

Do not store it, since its value is not guaranteed to be stable. A class that declares its own `equals` should declare
`hashCode` as well.

### Converting

#### toArray

Returns an array of plain values: an object becomes an array or a scalar, and a date becomes text. Use
[elements](#elements) to get the objects themselves.

| `KeyPreservation` | The keys of the collection                    |
|-------------------|-----------------------------------------------|
| `PRESERVE`        | Stay as they are. It is the default.          |
| `DISCARD`         | Are dropped, and the result is always a list. |

```php
$numbers = Collection::createFrom(elements: [1, 2, 3])->filter(static fn(int $value): bool => $value > 1);
$numbers->toArray();                                          # [1 => 2, 2 => 3]
$numbers->toArray(keyPreservation: KeyPreservation::DISCARD); # [2, 3]
```

The keys inside the elements always stay.

#### toJson

Returns the same values as [toArray](#toarray), in JSON. With the default, a collection that was filtered, sorted, or
had elements removed can become an object. Pass `DISCARD` when the reader expects a list.

```php
$numbers = Collection::createFrom(elements: [1, 2, 3])->filter(static fn(int $value): bool => $value > 1);
$numbers->toJson();                                          # {"1":2,"2":3}
$numbers->toJson(keyPreservation: KeyPreservation::DISCARD); # [2,3]
```

Raises `TinyBlocks\Mapper\Exceptions\UnmappableSource` when an element cannot be written in JSON, such as `INF` or a text
that is not valid UTF-8.

#### Building from rows

[tiny-blocks/mapper](https://github.com/tiny-blocks/mapper) builds a typed collection from arrays or JSON.
`#[ElementType]` tells it the class of the elements. Without the attribute, the elements stay as they come.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Collection\Collection;
use TinyBlocks\Mapper\ElementType;
use TinyBlocks\Mapper\Mapper;

final readonly class Product
{
    public function __construct(public int $cents, public string $name)
    {
    }
}

#[ElementType(Product::class)]
final class Products extends Collection
{
}

$products = Mapper::create()->toObject(type: Products::class, source: [
    ['cents' => 300, 'name' => 'pear'],
    ['cents' => 800, 'name' => 'fig']
]);

$products->first()->name; # pear
$products->toJson();      # [{"cents":300,"name":"pear"},{"cents":800,"name":"fig"}]
```

## FAQ

### 01. Should a collection be eager or lazy?

Both run the operations only when the collection is read. They differ in what they keep:

|                      | Eager                             | Lazy                                          |
|----------------------|-----------------------------------|-----------------------------------------------|
| Memory               | All the elements.                 | One element at a time.                        |
| Next reads           | Use the result that was kept.     | Read the source and run the operations again. |
| `first`, `findBy`... | Run the operations on everything. | Stop as soon as the answer is known.          |

Choose eager by default. Choose lazy for a source that is too large to hold in memory, or when few elements are needed.
`sort` and `groupBy` hold all the elements in both.

### 02. Why does the second read of a lazy collection fail?

It was created with `createLazyFrom` from a generator, a `PDOStatement`, or a `NoRewindIterator`, and PHP can read them
only once. Pass a closure that creates the generator, or that runs the query, to `createLazyFromClosure`. **Executing the
statement again does not renew the collection**, and one that was asked only for its first row mixes it with the new
ones.

### 03. Why are elements missing when a generator uses `yield from`?

`yield from` keeps the keys of each list it reads, so keys repeat, and an array holds only the last element of each key.
Pass `iterator_to_array($generator, false)` to `createFrom`, or create a lazy collection and convert it with
`KeyPreservation::DISCARD`.

## License

**Collection** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
