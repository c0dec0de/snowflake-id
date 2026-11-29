<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test\Sequence\Store;

use C0dec0de\Snowflake\Exception\ClockMovedBackwardsException;
use C0dec0de\Snowflake\Sequence\Store\InMemoryStore;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class InMemoryStoreTest extends TestCase
{
    public function testExhaustionAndClockStateAreScopedToEachNode(): void
    {
        $store = new InMemoryStore();

        self::assertSame(0, $store->tryReserve(3, 5, 20, 1));
        self::assertSame(1, $store->tryReserve(3, 5, 20, 1));
        self::assertNull($store->tryReserve(3, 5, 20, 1));
        self::assertSame(0, $store->tryReserve(3, 6, 19, 1));
        self::assertSame(0, $store->tryReserve(4, 5, 19, 1));
        self::assertSame(0, $store->tryReserve(3, 5, 21, 1));
        self::assertSame(1, $store->tryReserve(3, 6, 19, 1));

        $this->expectException(ClockMovedBackwardsException::class);
        $store->tryReserve(3, 5, 20, 1);
    }

    public function testReservationRejectsANegativeLimit(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new InMemoryStore()->tryReserve(0, 0, 10, -1);
    }
}
