<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test\Sequence\Store;

use C0dec0de\Snowflake\ClockInterface;
use C0dec0de\Snowflake\Sequence\Store\InMemoryStore;
use PHPUnit\Framework\TestCase;

class InMemoryStoreTest extends TestCase
{
    public function testSuccessSet(): void
    {
        $clock = $this->createMock(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(1750627216191);

        $store = new InMemoryStore($clock);
        $tick = \random_int(1, 100);
        $value = \random_int(0, PHP_INT_MAX);

        $store->set(
            tick: $tick,
            value: $value,
        );

        $valueFromStore = $store->get($tick);
        self::assertSame($value, $valueFromStore);
    }

    public function testNullValueSetForTick(): void
    {
        $clock = $this->createMock(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(1750627216191);

        $store = new InMemoryStore($clock);
        $tick = \random_int(1, 100);
        $value = null;

        $store->set(
            tick: $tick,
            value: $value,
        );

        $valueFromStore = $store->get($tick);
        self::assertNotSame($valueFromStore, $value);
    }

    public function testGetMissingTickReturnsZeroAsValue(): void
    {
        $clock = $this->createMock(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(1750627216191);

        $store = new InMemoryStore($clock);
        $tick = \random_int(1, 100);

        $missingValue = $store->get($tick);
        self::assertSame(0, $missingValue);
    }

    public function testSetValueWithNoValueInStoreForCurrentSequence(): void
    {
        $clock = $this->createMock(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(1750627216191);

        $store = new InMemoryStore($clock);
        $tick = \random_int(1, 100);
        $value = \random_int(0, PHP_INT_MAX);

        $store->set(
            tick: $tick,
            value: $value,
        );

        $valueFromStore = $store->get($tick);

        self::assertSame($value, $valueFromStore);
    }

    public function testSetValueWithExistValueInStoreForCurrentSequence(): void
    {
        $clock = $this->createMock(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(1750627216191);

        $store = new InMemoryStore($clock);
        $tick = \random_int(1, 100);

        $firstValue = \random_int(0, 3000);
        $secondValue = \random_int(3001, PHP_INT_MAX);

        $store->set(
            tick: $tick,
            value: $firstValue,
        );

        $store->set(
            tick: $tick,
            value: $secondValue,
        );

        $valueFromStore = $store->get($tick);
        self::assertSame($valueFromStore, $secondValue);
    }

    public function testSetNullValueWithNoValueInStoreForCurrentSequence(): void
    {
        $clock = $this->createMock(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(1750627216191);

        $store = new InMemoryStore($clock);
        $tick = \random_int(1, 100);

        $store->set(
            tick: $tick,
            value: null,
        );

        $valueFromStore = $store->get($tick);
        self::assertSame(0, $valueFromStore);
    }

    public function testSetNullValueWithExistValueInStoreForCurrentSequence(): void
    {
        $clock = $this->createMock(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(1750627216191);

        $store = new InMemoryStore($clock);
        $tick = \random_int(1, 100);

        $iterations = \random_int(2, 7);
        for ($i = 0; $i < $iterations; $i++) {
            $store->set(
                tick: $tick,
                value: null,
            );
        }

        $expectedValue = ($iterations - 1);
        $valueFromStore = $store->get($tick);

        self::assertSame($expectedValue, $valueFromStore);
    }

    public function testClearOutdatedSequences(): void
    {
        $clock = $this->createMock(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(1750627216191);

        $store = new InMemoryStore($clock);
        $tick = \random_int(1, 100);

        $iterations = \random_int(50, 70);
        for ($i = 0; $i < $iterations; $i++) {
            $store->set(
                tick: $tick,
                value: null,
            );
        }

        $valueFromStore = $store->get($tick);
        self::assertLessThan($iterations, $valueFromStore);
    }
}
