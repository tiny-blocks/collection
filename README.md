# Collection

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/collection/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Concrete implementation](#concrete-implementation)
    + [Extending Collection](#extending-collection)
    + [Mapping to and from a source](#mapping-to-and-from-a-source)
    + [Writing](#writing)
        - [Adding elements](#adding-elements)
        - [Merging collections](#merging-collections)
        - [Removing elements](#removing-elements)
    + [Filtering](#filtering)
        - [Filter by predicate](#filter-by-predicate)
    + [Ordering](#ordering)
        - [Sort by order and custom comparator](#sort-by-order-and-custom-comparator)
    + [Retrieving](#retrieving)
        - [Retrieve count](#retrieve-count)
        - [Check if empty](#check-if-empty)
        - [Retrieve by condition](#retrieve-by-condition)
        - [Retrieve single elements](#retrieve-single-elements)
        - [Retrieve collection segments](#retrieve-collection-segments)
        - [Retrieve all elements](#retrieve-all-elements)
    + [Comparing](#comparing)
        - [Check if collection contains element](#check-if-collection-contains-element)
        - [Compare collections for equality](#compare-collections-for-equality)
        - [Hash a collection](#hash-a-collection)
    + [Aggregation](#aggregation)
    + [Transforming](#transforming)
        - [Applying actions without modifying elements](#applying-actions-without-modifying-elements)
        - [Grouping elements](#grouping-elements)
        - [Mapping elements](#mapping-elements)
        - [Flattening elements](#flattening-elements)
        - [Convert to array](#convert-to-array)
        - [Convert to JSON](#convert-to-json)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

Models a type-safe, fluent collection API for PHP, unifying arrays, iterators,
and [generators](https://www.php.net/manual/en/language.generators.overview.php) behind a single
Collectible contract. Supports both eager and lazy evaluation pipelines, with chainable operations for mapping,
filtering, grouping, reducing, and joining. Designed for predictable memory and CPU profiles in data-intensive
workloads.

## Installation

```
composer require tiny-blocks/collection
```

## How to use

The library exposes the available behaviors through the `Collectible` interface and provides utilities to manipulate
collections of various types.

### Concrete implementation

The `Collection` class implements the `Collectible` interface and provides a concrete implementation for handling
collections.

It allows for adding, removing, filtering, and sorting elements, as well as transforming them into different formats
like arrays and JSON.

The class is designed to work with generic key-value pairs, ensuring type safety and flexibility for a variety of use
cases.

```php
<?php

declare(strict_types=1);

namespace Example;

use TinyBlocks\Collection\Collection;
use TinyBlocks\Collection\Order;
use TinyBlocks\Collection\KeyPreservation;

$collection = Collection::createFrom(elements: [1, 2, 3, 4, 5])
    ->add(6, 7)
    ->sort(order: Order::ASCENDING_VALUE)
    ->filter(predicates: static fn(int $value): bool => $value > 3)
    ->map(transformations: static fn(int $value): int => $value * 2)
    ->toArray(keyPreservation: KeyPreservation::DISCARD);

# Output: [8, 10, 12, 14]
```

### Extending Collection

Domain collections should extend the `Collection` class to inherit all collection behavior:

```php
<?php

declare(strict_types=1);

namespace Example;

use TinyBlocks\Collection\Collection;

final class Invoices extends Collection
{
    public function totalAmount(): float
    {
        return $this->reduce(
            accumulator: static fn(float $carry, Invoice $invoice): float => $carry + $invoice->amount,
            initial: 0.0
        );
    }
}
```

### Mapping to and from a source

`Collection` implements the `IterableMappable` contract from
[tiny-blocks/mapper](https://github.com/tiny-blocks/mapper), so a collection maps itself to and from arrays,
JSON, and iterables. PHP carries no runtime element type for a collection, so a typed collection declares its
element with the `#[ElementType]` attribute. The mapper builds each element through the declared type. Without
the attribute, elements pass through unchanged.

An invoice the collection holds.

```php
<?php

declare(strict_types=1);

namespace Example;

final readonly class Invoice
{
    public function __construct(public string $id, public float $amount, public string $customer)
    {
    }
}
```

The collection declares its element type with the attribute.

```php
<?php

declare(strict_types=1);

namespace Example;

use TinyBlocks\Collection\Collection;
use TinyBlocks\Mapper\ElementType;

#[ElementType(Invoice::class)]
final class Invoices extends Collection
{
}
```

The mapper builds the typed collection from a list of rows and serializes it back symmetrically.

```php
<?php

declare(strict_types=1);

use Example\Invoices;
use TinyBlocks\Mapper\Mapper;

$mapper = Mapper::create();

$invoices = $mapper->toObject(type: Invoices::class, source: [
    ['id' => 'INV-001', 'amount' => 100.0, 'customer' => 'Alice'],
    ['id' => 'INV-002', 'amount' => 200.0, 'customer' => 'Bob']
]);

$rows = $mapper->toArray(source: $invoices);
```

`toArray` and `toJson` on the collection produce the same portable shape, so a collection serializes without an
explicit `Mapper` at the call site.

### Writing

These methods enable adding, removing, and modifying elements in the Collection.

#### Adding elements

* `add`: Returns a new collection with the specified elements appended.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFrom(elements: [1, 2, 3]);
  $collection->add(4, 5, 6);
  ```

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFromEmpty();
  $collection->add('X', 'Y', 'Z');
  ```

  Consecutive calls share a single pipeline stage, so adding in a loop stays close to linear.

#### Merging collections

* `merge`: Merges the elements of another Collectible into the current Collection.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collectionA = Collection::createFrom(elements: [1, 2]);
  $collectionB = Collection::createFrom(elements: [3, 4]);
  $collectionA->merge(other: $collectionB);
  ```

#### Removing elements

* `remove`: Returns a new collection with all occurrences of the specified element removed. Elements are compared by
  the rules of [contains](#check-if-collection-contains-element).

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFrom(elements: [1, 2, 3]);
  $collection->remove(element: 1);
  ```
* `removeAll`: Returns a new collection with elements removed.

    + **With a predicate**: Removes only the elements that satisfy the given predicate.

      ```php
      <?php

      declare(strict_types=1);

      use TinyBlocks\Collection\Collection;

      $collection = Collection::createFrom(elements: $amounts);
      $collection->removeAll(predicate: static fn(Amount $amount): bool => $amount->value > 10.0);
      ```
    + **Without a predicate**: Removes all elements from the Collection.

      ```php
      <?php

      declare(strict_types=1);

      use TinyBlocks\Collection\Collection;

      $collection = Collection::createFrom(elements: [1, 2, 3]);
      $collection->removeAll();
      ```

### Filtering

These methods enable filtering elements in the Collection based on specific conditions.

#### Filter by predicate

* `filter`: Retains only elements satisfying all given predicates.

    + **With predicates**: Retains elements that satisfy the provided predicates.

      ```php
      <?php

      declare(strict_types=1);

      use TinyBlocks\Collection\Collection;

      $collection = Collection::createFrom(elements: $amounts);
      $collection->filter(predicates: static fn(Amount $amount): bool => $amount->value > 100);
      ```
    + **Without predicates**: Removes all falsy values (e.g., `null`, `false`, `0`, `''`, empty arrays).

      ```php
      <?php

      declare(strict_types=1);

      use TinyBlocks\Collection\Collection;

      $collection = Collection::createFrom(elements: [0, 1, null, 2, '', 3]);
      $collection->filter();
      ```

### Ordering

These methods enable sorting elements in the Collection based on the specified order and optional comparator.

#### Sort by order and custom comparator

* `sort`: Returns a new sorted collection. Elements keep their keys, and equal elements keep their order.

  ```
  Order::ASCENDING_KEY: Sorts the collection in ascending order by key.
  Order::DESCENDING_KEY: Sorts the collection in descending order by key.
  Order::ASCENDING_VALUE: Sorts the collection in ascending order by value.
  Order::DESCENDING_VALUE: Sorts the collection in descending order by value.
  ```

  By default, `Order::ASCENDING_KEY` is used.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;
  use TinyBlocks\Collection\Order;

  $collection = Collection::createFrom(elements: [3, 1, 2]);
  $collection->sort(order: Order::DESCENDING_VALUE);
  ```

  Sort the Collection using a custom comparator to determine how elements should be compared.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;
  use TinyBlocks\Collection\Order;

  $collection = Collection::createFrom(elements: $amounts);
  $collection->sort(
      order: Order::ASCENDING_VALUE,
      comparator: static fn(Amount $first, Amount $second): int => $first->value <=> $second->value
  );
  ```

### Retrieving

These methods allow access to elements within the Collection, such as fetching the first or last element, counting the
elements, or finding elements that match a specific condition.

#### Retrieve count

* `count`: Returns the total number of elements in the Collection.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFrom(elements: [1, 2, 3]);
  $collection->count();
  ```

#### Check if empty

* `isEmpty`: Determines whether the collection has no elements.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFromEmpty();
  $collection->isEmpty();
  ```

#### Retrieve by condition

* `findBy`: Finds the first element that satisfies any given predicate, or returns `null` if no predicate matches.
  When called without predicates, it returns `null`.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFrom(elements: $cryptos);
  $collection->findBy(predicates: static fn(CryptoCurrency $crypto): bool => $crypto->symbol === 'ETH');
  ```

#### Retrieve single elements

* `first`: Retrieves the first element from the Collection or returns a default value if the Collection is empty.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFrom(elements: [1, 2, 3]);
  $collection->first(defaultValueIfNotFound: 'fallback');
  ```
* `getBy`: Retrieves an element by its zero-based position or returns a default value if there is none. The position
  is the place of the element in the iteration, whatever its key.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;
  use TinyBlocks\Collection\Order;

  $collection = Collection::createFrom(elements: ['c' => 3, 'a' => 1, 'b' => 2]);
  $collection->getBy(index: 0, defaultValueIfNotFound: 'fallback');                                       # 3
  $collection->sort(order: Order::ASCENDING_VALUE)->getBy(index: 0, defaultValueIfNotFound: 'fallback'); # 1
  ```
* `last`: Retrieves the last element from the Collection or returns a default value if the Collection is empty.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFrom(elements: [1, 2, 3]);
  $collection->last(defaultValueIfNotFound: 'fallback');
  ```

#### Retrieve collection segments

* `slice`: Extracts a contiguous segment of the collection, starting at the specified offset.
  If length is not provided or set to -1, it returns all elements from the specified offset to the end.
  If length is below -1, it excludes that many elements from the end, so -2 leaves out the last two.
  A negative offset raises `NegativeSliceOffset`.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFrom(elements: [1, 2, 3, 4, 5]);
  $collection->slice(offset: 1, length: 2);  # 2, 3
  $collection->slice(offset: 1, length: -2); # 2, 3
  ```

#### Retrieve all elements

* `elements`: Returns the elements as they are, under their keys. Objects stay objects, unlike in
  [toArray](#convert-to-array), which serializes them.

  ```php
  <?php

  declare(strict_types=1);

  namespace Example;

  use DateTimeImmutable;
  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFrom(elements: [new DateTimeImmutable('2026-01-01T00:00:00+00:00')]);
  $collection->elements(); # [DateTimeImmutable]
  $collection->toArray();  # ['2026-01-01T00:00:00+00:00']
  ```

### Comparing

These methods enable comparing collections to check for equality or to verify element membership.

#### Check if collection contains element

* `contains`: Checks if the Collection contains a specific element.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFrom(elements: [1, 2, 3]);
  $collection->contains(element: 5);
  ```

  `contains`, `remove`, and `equals` compare two elements by the first of these rules that applies to them:

    + Scalars, `null`, and arrays compare with `===`, and so does an object with anything that is not an object.
    + An instance is always equal to itself. Enums, and native objects that hide their state (connections, iterators),
      are equal only to themselves.
    + Objects of the same class that declare a public `equals` compare through it. A date class has to declare
      `hashCode` as well.
    + Dates compare by the moment they represent, whatever their class and timezone.
    + Any other objects are equal when they have the same class and equal properties. Scalars in the properties compare
      with `===`, arrays in the properties compare by key in any order, and objects in the properties compare by these
      rules, even when they refer to each other in cycles.

  The postal code an object holds is then never confused with another one that is the same number.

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

  $collection = Collection::createFrom(elements: [new PostalCode(value: '00123')]);
  $collection->contains(element: new PostalCode(value: '00123')); # true
  $collection->contains(element: new PostalCode(value: '123'));   # false
  ```

#### Compare collections for equality

* `equals`: Compares the current Collection with another collection for element-wise equality. The order counts. The
  keys and the class of the collection do not.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collectionA = Collection::createFrom(elements: [1, 2, 3]);
  $collectionB = Collection::createFrom(elements: [1, 2, 3]);
  $collectionA->equals(other: $collectionB);
  ```

#### Hash a collection

* `hashCode`: Returns a hash derived from the elements, in order. Equal collections have the same hash.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collectionA = Collection::createFrom(elements: [1, 2, 3]);
  $collectionB = Collection::createLazyFrom(elements: [1, 2, 3]);
  $collectionA->hashCode() === $collectionB->hashCode(); # true
  ```

  An element that declares `equals` without `hashCode` contributes only its class to the hash. A subclass of `Collection`
  that overrides `equals` has to override `hashCode` as well. Stability across versions is not guaranteed, so the hash is
  not meant to be stored.

  With `equals` and `hashCode`, a collection takes part in the comparison of a
  [value object](https://github.com/tiny-blocks/value-object) that holds it, from its version 5.1 on. Two value objects
  that hold equal collections are equal.

### Aggregation

These methods perform operations that return a single value based on the Collection's content, such as summing or
combining elements.

* `reduce`: Combines all elements in the Collection into a single value using the provided accumulator function and an
  initial value. This method is helpful for accumulating results, like summing or concatenating values.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFrom(elements: [10.0, 20.0, 30.0]);
  $collection->reduce(
      accumulator: static fn(float $carry, float $amount): float => $carry + $amount,
      initial: 0.0
  );
  ```
* `joinToString`: Joins all elements into a string with the given separator.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFrom(elements: ['a', 'b', 'c']);
  $collection->joinToString(separator: ', ');
  ```

### Transforming

These methods allow the Collection's elements to be transformed or converted into different formats.

#### Applying actions without modifying elements

* `each`: Executes actions on each element in the Collection without modification.
  The method is helpful for performing side effects, such as logging or accumulating values.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $total = 0.0;
  $collection = Collection::createFrom(elements: $amounts);
  $collection->each(actions: static function (Amount $amount) use (&$total): void {
      $total += $amount->value;
  });
  ```

#### Grouping elements

* `groupBy`: Groups the elements in the Collection based on the provided classifier.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFrom(elements: $amounts);
  $collection->groupBy(classifier: static fn(Amount $amount): string => $amount->currency->name);
  ```

#### Mapping elements

* `map`: Applies transformations to each element in the Collection and returns a new collection with the transformed
  elements.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFrom(elements: [1, 2, 3]);
  $collection->map(transformations: static fn(int $value): int => $value * 2);
  ```

  Each transformation receives the value and its key, as predicates and actions do. A native function that takes one
  argument, or that gives another meaning to the second one, has to be wrapped in a closure.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFrom(elements: ['a' => ' x ', 'b' => ' y ']);
  $collection->map(transformations: static fn(string $value): string => trim($value));
  $collection->map(transformations: static fn(string $value, string $key): string => sprintf('%s=%s', $key, $value));
  ```

#### Flattening elements

* `flatten`: Flattens nested iterables by exactly one level. Non-iterable elements are yielded as-is.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;

  $collection = Collection::createFrom(elements: [[1, 2], [3, 4], 5]);
  $collection->flatten();
  ```

#### Convert to array

* `toArray`: Converts the Collection into an array of portable values. The elements are serialized: an object becomes
  an array or a scalar, and a date becomes text. Use [elements](#retrieve-all-elements) to keep them as they are.

  ```
  KeyPreservation::DISCARD: Converts while discarding the keys.
  KeyPreservation::PRESERVE: Converts while preserving the original keys.
  ```

  By default, `KeyPreservation::PRESERVE` is used. `KeyPreservation::DISCARD` reaches only the keys of the collection.
  The keys inside the elements stay as they are.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;
  use TinyBlocks\Collection\KeyPreservation;

  $collection = Collection::createFrom(elements: [3 => ['id' => 1], 7 => ['id' => 2]]);
  $collection->toArray(keyPreservation: KeyPreservation::DISCARD); # [['id' => 1], ['id' => 2]]
  ```

#### Convert to JSON

* `toJson`: Converts the Collection into a JSON string.

  ```
  KeyPreservation::DISCARD: Converts while discarding the keys.
  KeyPreservation::PRESERVE: Converts while preserving the original keys.
  ```

  By default, `KeyPreservation::PRESERVE` is used. `KeyPreservation::DISCARD` reaches only the keys of the collection.
  The keys inside the elements stay as they are.

  ```php
  <?php

  declare(strict_types=1);

  use TinyBlocks\Collection\Collection;
  use TinyBlocks\Collection\KeyPreservation;

  $collection = Collection::createFrom(elements: [3 => ['id' => 1], 7 => ['id' => 2]]);
  $collection->toJson(keyPreservation: KeyPreservation::DISCARD); # [{"id":1},{"id":2}]
  ```

## FAQ

### 01. Why is my iterator consumed after certain operations?

The `Collection` class leverages [PHP's Generators](https://www.php.net/manual/en/language.generators.overview.php) to
provide lazy evaluation, meaning elements are only generated as needed.

It cannot be reused once a generator is consumed (i.e., after you iterate over it or apply certain operations).

This behavior is intended to optimize memory usage and performance but can sometimes lead to confusion when reusing an
iterator after operations like `count`, `toJson`, or `toArray`.

Comparing is the exception. `equals`, `hashCode`, and a `contains` or `remove` that compares collections with each other
keep in memory what they read from a generator, so its elements remain available afterwards.

### 02. How does lazy evaluation affect memory usage in Collection?

Lazy evaluation, enabled by [PHP's Generators](https://www.php.net/manual/en/language.generators.overview.php), allows
`Collection` to handle large datasets without loading all elements into memory at once.

This results in significant memory savings when working with large datasets or performing complex
chained operations.

However, this also means that some operations will consume the generator, and you cannot access the elements unless you
recreate the `Collection`. Use `createLazyFromClosure` for a source that has to be read more than once. The closure is
invoked again on every read.

### 03. Why are elements missing when my generator uses `yield from`?

`yield from` keeps the keys of what it delegates to, so a generator that reads two pages yields the keys `0`, `1`, ...
twice. An array holds one element per key, and only the last one remains.

* `createFrom` and `createFromClosure` store the source in an array. Pass `iterator_to_array($generator, false)` to keep
  every element.
* A lazy collection keeps every element while it streams. When it is converted with `toArray` or `toJson`, use
  `KeyPreservation::DISCARD`.

### 04. What is the difference between eager and lazy evaluation?

Both modes share the same execution model. Transforming operations append a stage to the pipeline at the call site
without iterating. Terminal operations run the fused pass over all chained stages.

The difference is what each mode does at creation and after the fused pass completes:

* **Eager** (`createFrom*`): the source is materialized into an array at creation. The first terminal call runs the
  fused pass and caches the result. Subsequent terminal calls reuse the cache.
* **Lazy** (`createLazyFrom*`): the source is stored by reference. Every terminal call re-runs the entire pipeline.

**Notation.** `n` = source size at the terminal call. `P` = total cost of the fused pass, equal to the sum of the
per-element contributions of every chained stage. For a pipeline of pure per-element stages, `P` is O(n · s), where
`s` is the number of stages. Non-linear stages (`sort`, `groupBy`) dominate `P`.

#### Creation

| Method                  | Eager                                                             | Lazy                                                           |
|-------------------------|-------------------------------------------------------------------|----------------------------------------------------------------|
| `createFrom`            | O(n) time, O(n) space. Iterates the input once and stores it.     | —                                                              |
| `createFromEmpty`       | O(1) time, O(1) space.                                            | —                                                              |
| `createFromClosure`     | O(n) time, O(n) space. Invokes the factory and stores the result. | —                                                              |
| `createLazyFrom`        | —                                                                 | O(1) time, O(1) space. Stores the iterable by reference.       |
| `createLazyFromEmpty`   | —                                                                 | O(1) time, O(1) space.                                         |
| `createLazyFromClosure` | —                                                                 | O(1) time, O(1) space. Stores the factory without invoking it. |

#### Transforming

Transforming methods append a pipeline stage at the call site and execute only during the fused pass. Consecutive calls
to `add`, to `merge`, or to `remove` share a single stage.

| Method      | Call site (both modes) | Contribution to the fused pass                                                           |
|-------------|------------------------|------------------------------------------------------------------------------------------|
| `add`       | Amortized O(log m).    | O(m) time, O(m) space, where `m` is the number of appended elements.                     |
| `merge`     | Amortized O(log m).    | O(m) time, O(m) space, where `m` is the number of elements in the other collection.      |
| `remove`    | Amortized O(log m).    | O(n · r) time, O(1) space, where `r` is the number of elements to remove.                |
| `removeAll` | O(1) time, O(1) space. | O(n) time, O(1) space.                                                                   |
| `filter`    | O(1) time, O(1) space. | O(n · p) time, O(1) space, where `p` is the number of predicates.                        |
| `flatten`   | O(1) time, O(1) space. | O(n + s) time, O(1) space, where `s` is the total number of nested elements.             |
| `map`       | O(1) time, O(1) space. | O(n · t) time, O(1) space, where `t` is the number of transformations.                   |
| `slice`     | O(1) time, O(1) space. | O(min(offset + length, n)) time, O(1) space. Short-circuits once the segment is emitted. |
| `groupBy`   | O(1) time, O(1) space. | O(n) time, O(n) space. Buffers all groups before emitting. Breaks streaming.             |
| `sort`      | O(1) time, O(1) space. | O(n log n) time, O(n) space. Buffers all elements before emitting. Breaks streaming.     |

#### Terminal

Terminal methods trigger the fused pass. Eager cells show **first call / subsequent calls** when they differ.
Subsequent calls read the cache without re-running the pipeline.

| Method         | Eager                                                                                              | Lazy                                                             |
|----------------|----------------------------------------------------------------------------------------------------|------------------------------------------------------------------|
| `elements`     | Amortized O(P) / O(1).                                                                             | O(P) per call. O(n) space.                                       |
| `count`        | Amortized O(P) / O(1).                                                                             | O(P) per call. Must reach the end.                               |
| `first`        | Amortized O(P) / O(1).                                                                             | O(P_first) per call. Short-circuits at the first element.        |
| `last`         | Amortized O(P) / O(1).                                                                             | O(P) per call. Must reach the end.                               |
| `getBy`        | Amortized O(P) / O(1) for a list, O(index) for any other keys.                                     | O(P_index) per call. Short-circuits at the requested position.   |
| `isEmpty`      | Amortized O(P) / O(1).                                                                             | O(P_first) per call. Short-circuits at the first element.        |
| `contains`     | O(P + n) / O(n). Short-circuits at the first match.                                                | O(P) per call. Short-circuits at the first match.                |
| `findBy`       | O(P + n · p) / O(n · p), where `p` is the number of predicates. Short-circuits at the first match. | O(P + p) per emitted element. Short-circuits at the first match. |
| `each`         | O(P + n · a) / O(n · a), where `a` is the number of actions.                                       | O(P + n · a) per call.                                           |
| `equals`       | O(P + n) / O(n). Short-circuits at the first mismatch.                                             | O(P + n) per call. Short-circuits at the first mismatch.         |
| `hashCode`     | O(P + n) / O(n) time, O(1) intermediate space.                                                     | O(P + n) per call.                                               |
| `joinToString` | O(P + n) / O(n) time, O(n) space.                                                                  | O(P + n) per call.                                               |
| `reduce`       | O(P + n) / O(n) time, O(1) intermediate space.                                                     | O(P + n) per call.                                               |
| `toArray`      | O(P + n) / O(n) time, O(n) space.                                                                  | O(P + n) per call.                                               |
| `toJson`       | O(P + n) / O(n) time, O(n) space.                                                                  | O(P + n) per call.                                               |

Eager aggregation terminals iterate the cached array without re-running the pipeline. Lazy terminals re-run the
pipeline on every call. Eager indexing terminals (`elements`, `count`, `first`, `last`, `isEmpty`) return in O(1) from
the cache after the first access, and so does `getBy` when the keys are a list.

## License

Collection is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
