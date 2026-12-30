<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Unit;

use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use TinyBlocks\Collection\Internal\Comparing\ObjectTypes;
use TinyBlocks\Collection\Internal\Comparing\Sought\SoughtElement;
use TinyBlocks\Collection\Internal\Elements;
use TinyBlocks\Collection\Internal\Hashing\Content;
use TinyBlocks\Collection\Internal\Hashing\Fingerprint;
use TinyBlocks\Collection\Internal\Operations\Resolving\Each;
use TinyBlocks\Collection\Internal\Operations\Resolving\Equality;
use TinyBlocks\Collection\Internal\Operations\Resolving\Extreme;
use TinyBlocks\Collection\Internal\Operations\Resolving\Find;
use TinyBlocks\Collection\Internal\Operations\Resolving\Join;
use TinyBlocks\Collection\Internal\Operations\Resolving\Position;
use TinyBlocks\Collection\Internal\Operations\Resolving\Reduce;
use TinyBlocks\Collection\Internal\Operations\Resolving\Size;
use TinyBlocks\Collection\Internal\Operations\Values;
use TinyBlocks\Collection\Internal\Retention;
use TinyBlocks\Collection\Internal\Stages;

final class ResolvingSurfaceConstructorTest extends TestCase
{
    public function testEachSurfaceWhenConstructedThroughReflectionThenIsNeverPubliclyInstantiable(): void
    {
        /** @Given the reflection of the private constructor of the Each surface */
        $constructor = new ReflectionMethod(Each::class, '__construct');

        /** @And an instance allocated without invoking the constructor */
        $instance = $constructor->getDeclaringClass()->newInstanceWithoutConstructor();

        /** @When the private constructor is invoked through reflection */
        $constructor->invoke($instance);

        /** @Then the constructor is private, so the surface is never publicly instantiable */
        self::assertTrue($constructor->isPrivate());

        /** @And the reflection produces an instance of the surface */
        self::assertSame(Each::class, $instance::class);
    }

    public function testFindSurfaceWhenConstructedThroughReflectionThenIsNeverPubliclyInstantiable(): void
    {
        /** @Given the reflection of the private constructor of the Find surface */
        $constructor = new ReflectionMethod(Find::class, '__construct');

        /** @And an instance allocated without invoking the constructor */
        $instance = $constructor->getDeclaringClass()->newInstanceWithoutConstructor();

        /** @When the private constructor is invoked through reflection */
        $constructor->invoke($instance);

        /** @Then the constructor is private, so the surface is never publicly instantiable */
        self::assertTrue($constructor->isPrivate());

        /** @And the reflection produces an instance of the surface */
        self::assertSame(Find::class, $instance::class);
    }

    public function testJoinSurfaceWhenConstructedThroughReflectionThenIsNeverPubliclyInstantiable(): void
    {
        /** @Given the reflection of the private constructor of the Join surface */
        $constructor = new ReflectionMethod(Join::class, '__construct');

        /** @And an instance allocated without invoking the constructor */
        $instance = $constructor->getDeclaringClass()->newInstanceWithoutConstructor();

        /** @When the private constructor is invoked through reflection */
        $constructor->invoke($instance);

        /** @Then the constructor is private, so the surface is never publicly instantiable */
        self::assertTrue($constructor->isPrivate());

        /** @And the reflection produces an instance of the surface */
        self::assertSame(Join::class, $instance::class);
    }

    public function testSizeSurfaceWhenConstructedThroughReflectionThenIsNeverPubliclyInstantiable(): void
    {
        /** @Given the reflection of the private constructor of the Size surface */
        $constructor = new ReflectionMethod(Size::class, '__construct');

        /** @And an instance allocated without invoking the constructor */
        $instance = $constructor->getDeclaringClass()->newInstanceWithoutConstructor();

        /** @When the private constructor is invoked through reflection */
        $constructor->invoke($instance);

        /** @Then the constructor is private, so the surface is never publicly instantiable */
        self::assertTrue($constructor->isPrivate());

        /** @And the reflection produces an instance of the surface */
        self::assertSame(Size::class, $instance::class);
    }

    public function testReduceSurfaceWhenConstructedThroughReflectionThenIsNeverPubliclyInstantiable(): void
    {
        /** @Given the reflection of the private constructor of the Reduce surface */
        $constructor = new ReflectionMethod(Reduce::class, '__construct');

        /** @And an instance allocated without invoking the constructor */
        $instance = $constructor->getDeclaringClass()->newInstanceWithoutConstructor();

        /** @When the private constructor is invoked through reflection */
        $constructor->invoke($instance);

        /** @Then the constructor is private, so the surface is never publicly instantiable */
        self::assertTrue($constructor->isPrivate());

        /** @And the reflection produces an instance of the surface */
        self::assertSame(Reduce::class, $instance::class);
    }

    public function testStagesSurfaceWhenConstructedThroughReflectionThenIsNeverPubliclyInstantiable(): void
    {
        /** @Given the reflection of the private constructor of the Stages surface */
        $constructor = new ReflectionMethod(Stages::class, '__construct');

        /** @And an instance allocated without invoking the constructor */
        $instance = $constructor->getDeclaringClass()->newInstanceWithoutConstructor();

        /** @When the private constructor is invoked through reflection */
        $constructor->invoke($instance);

        /** @Then the constructor is private, so the surface is never publicly instantiable */
        self::assertTrue($constructor->isPrivate());

        /** @And the reflection produces an instance of the surface */
        self::assertSame(Stages::class, $instance::class);
    }

    public function testValuesSurfaceWhenConstructedThroughReflectionThenIsNeverPubliclyInstantiable(): void
    {
        /** @Given the reflection of the private constructor of the Values surface */
        $constructor = new ReflectionMethod(Values::class, '__construct');

        /** @And an instance allocated without invoking the constructor */
        $instance = $constructor->getDeclaringClass()->newInstanceWithoutConstructor();

        /** @When the private constructor is invoked through reflection */
        $constructor->invoke($instance);

        /** @Then the constructor is private, so the surface is never publicly instantiable */
        self::assertTrue($constructor->isPrivate());

        /** @And the reflection produces an instance of the surface */
        self::assertSame(Values::class, $instance::class);
    }

    public function testContentSurfaceWhenConstructedThroughReflectionThenIsNeverPubliclyInstantiable(): void
    {
        /** @Given the reflection of the private constructor of the Content surface */
        $constructor = new ReflectionMethod(Content::class, '__construct');

        /** @And an instance allocated without invoking the constructor */
        $instance = $constructor->getDeclaringClass()->newInstanceWithoutConstructor();

        /** @When the private constructor is invoked through reflection */
        $constructor->invoke($instance);

        /** @Then the constructor is private, so the surface is never publicly instantiable */
        self::assertTrue($constructor->isPrivate());

        /** @And the reflection produces an instance of the surface */
        self::assertSame(Content::class, $instance::class);
    }

    public function testExtremeSurfaceWhenConstructedThroughReflectionThenIsNeverPubliclyInstantiable(): void
    {
        /** @Given the reflection of the private constructor of the Extreme surface */
        $constructor = new ReflectionMethod(Extreme::class, '__construct');

        /** @And an instance allocated without invoking the constructor */
        $instance = $constructor->getDeclaringClass()->newInstanceWithoutConstructor();

        /** @When the private constructor is invoked through reflection */
        $constructor->invoke($instance);

        /** @Then the constructor is private, so the surface is never publicly instantiable */
        self::assertTrue($constructor->isPrivate());

        /** @And the reflection produces an instance of the surface */
        self::assertSame(Extreme::class, $instance::class);
    }

    public function testElementsSurfaceWhenConstructedThroughReflectionThenIsNeverPubliclyInstantiable(): void
    {
        /** @Given the reflection of the private constructor of the Elements surface */
        $constructor = new ReflectionMethod(Elements::class, '__construct');

        /** @And an instance allocated without invoking the constructor */
        $instance = $constructor->getDeclaringClass()->newInstanceWithoutConstructor();

        /** @When the private constructor is invoked through reflection */
        $constructor->invoke($instance);

        /** @Then the constructor is private, so the surface is never publicly instantiable */
        self::assertTrue($constructor->isPrivate());

        /** @And the reflection produces an instance of the surface */
        self::assertSame(Elements::class, $instance::class);
    }

    public function testEqualitySurfaceWhenConstructedThroughReflectionThenIsNeverPubliclyInstantiable(): void
    {
        /** @Given the reflection of the private constructor of the Equality surface */
        $constructor = new ReflectionMethod(Equality::class, '__construct');

        /** @And an instance allocated without invoking the constructor */
        $instance = $constructor->getDeclaringClass()->newInstanceWithoutConstructor();

        /** @When the private constructor is invoked through reflection */
        $constructor->invoke($instance);

        /** @Then the constructor is private, so the surface is never publicly instantiable */
        self::assertTrue($constructor->isPrivate());

        /** @And the reflection produces an instance of the surface */
        self::assertSame(Equality::class, $instance::class);
    }

    public function testPositionSurfaceWhenConstructedThroughReflectionThenIsNeverPubliclyInstantiable(): void
    {
        /** @Given the reflection of the private constructor of the Position surface */
        $constructor = new ReflectionMethod(Position::class, '__construct');

        /** @And an instance allocated without invoking the constructor */
        $instance = $constructor->getDeclaringClass()->newInstanceWithoutConstructor();

        /** @When the private constructor is invoked through reflection */
        $constructor->invoke($instance);

        /** @Then the constructor is private, so the surface is never publicly instantiable */
        self::assertTrue($constructor->isPrivate());

        /** @And the reflection produces an instance of the surface */
        self::assertSame(Position::class, $instance::class);
    }

    public function testRetentionSurfaceWhenConstructedThroughReflectionThenIsNeverPubliclyInstantiable(): void
    {
        /** @Given the reflection of the private constructor of the Retention surface */
        $constructor = new ReflectionMethod(Retention::class, '__construct');

        /** @And an instance allocated without invoking the constructor */
        $instance = $constructor->getDeclaringClass()->newInstanceWithoutConstructor();

        /** @When the private constructor is invoked through reflection */
        $constructor->invoke($instance);

        /** @Then the constructor is private, so the surface is never publicly instantiable */
        self::assertTrue($constructor->isPrivate());

        /** @And the reflection produces an instance of the surface */
        self::assertSame(Retention::class, $instance::class);
    }

    public function testFingerprintSurfaceWhenConstructedThroughReflectionThenIsNeverPubliclyInstantiable(): void
    {
        /** @Given the reflection of the private constructor of the Fingerprint surface */
        $constructor = new ReflectionMethod(Fingerprint::class, '__construct');

        /** @And an instance allocated without invoking the constructor */
        $instance = $constructor->getDeclaringClass()->newInstanceWithoutConstructor();

        /** @When the private constructor is invoked through reflection */
        $constructor->invoke($instance);

        /** @Then the constructor is private, so the surface is never publicly instantiable */
        self::assertTrue($constructor->isPrivate());

        /** @And the reflection produces an instance of the surface */
        self::assertSame(Fingerprint::class, $instance::class);
    }

    public function testObjectTypesSurfaceWhenConstructedThroughReflectionThenIsNeverPubliclyInstantiable(): void
    {
        /** @Given the reflection of the private constructor of the ObjectTypes surface */
        $constructor = new ReflectionMethod(ObjectTypes::class, '__construct');

        /** @And an instance allocated without invoking the constructor */
        $instance = $constructor->getDeclaringClass()->newInstanceWithoutConstructor();

        /** @When the private constructor is invoked through reflection */
        $constructor->invoke($instance);

        /** @Then the constructor is private, so the surface is never publicly instantiable */
        self::assertTrue($constructor->isPrivate());

        /** @And the reflection produces an instance of the surface */
        self::assertSame(ObjectTypes::class, $instance::class);
    }

    public function testSoughtElementSurfaceWhenConstructedThroughReflectionThenIsNeverPubliclyInstantiable(): void
    {
        /** @Given the reflection of the private constructor of the SoughtElement surface */
        $constructor = new ReflectionMethod(SoughtElement::class, '__construct');

        /** @And an instance allocated without invoking the constructor */
        $instance = $constructor->getDeclaringClass()->newInstanceWithoutConstructor();

        /** @When the private constructor is invoked through reflection */
        $constructor->invoke($instance);

        /** @Then the constructor is private, so the surface is never publicly instantiable */
        self::assertTrue($constructor->isPrivate());

        /** @And the reflection produces an instance of the surface */
        self::assertSame(SoughtElement::class, $instance::class);
    }
}
