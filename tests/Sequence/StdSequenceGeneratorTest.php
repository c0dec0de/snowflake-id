<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test\Sequence;

use C0dec0de\Snowflake\ClockInterface;
use C0dec0de\Snowflake\Exception\ClockMovedBackwardsException;
use C0dec0de\Snowflake\Exception\SequenceWaitTimeoutException;
use C0dec0de\Snowflake\Sequence\SequenceRequest;
use C0dec0de\Snowflake\Sequence\StdSequenceGenerator;
use C0dec0de\Snowflake\Sequence\Store\InMemoryStore;
use C0dec0de\Snowflake\Sequence\Store\StoreInterface;
use phpmock\phpunit\PHPMock;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class StdSequenceGeneratorTest extends TestCase
{
    use PHPMock;

    public function testReservesUsingTheRequestedNodeAndLimit(): void
    {
        $store = $this->createMock(StoreInterface::class);
        $store->expects(self::once())->method('tryReserve')->with(3, 5, 10, 31)->willReturn(7);
        $clock = $this->createMock(ClockInterface::class);
        $clock->expects(self::once())->method('msTimestamp')->willReturn(10);

        $reservation = new StdSequenceGenerator($store)->next(new SequenceRequest(3, 5, 0, 16, 31), $clock);

        self::assertSame(10, $reservation->tick);
        self::assertSame(7, $reservation->sequence);
    }

    public function testRereadsAStaleTickOnce(): void
    {
        $store = new InMemoryStore();
        $store->tryReserve(3, 5, 11, 4095);
        $clock = $this->createMock(ClockInterface::class);
        $clock->expects(self::exactly(2))->method('msTimestamp')->willReturn(10, 11);

        $reservation = new StdSequenceGenerator($store)->next(new SequenceRequest(3, 5, 0, 16, 4095), $clock);

        self::assertSame(11, $reservation->tick);
        self::assertSame(1, $reservation->sequence);
    }

    public function testStopsWhenTheSecondTickIsStillStale(): void
    {
        $store = new InMemoryStore();
        $store->tryReserve(3, 5, 12, 4095);
        $clock = $this->createMock(ClockInterface::class);
        $clock->expects(self::exactly(2))->method('msTimestamp')->willReturn(10, 11);

        $this->expectException(ClockMovedBackwardsException::class);
        $this->expectExceptionMessage('The clock moved backwards from 12 to 11 milliseconds.');

        new StdSequenceGenerator($store)->next(new SequenceRequest(3, 5, 0, 16, 4095), $clock);
    }

    public function testClockRollbackWhileWaitingDoesNotReserveAnotherSequence(): void
    {
        $store = $this->createMock(StoreInterface::class);
        $store->expects(self::once())->method('tryReserve')->with(3, 5, 10, 4095)->willReturn(null);
        $clock = self::createStub(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(10, 9);

        $generator = new StdSequenceGenerator($store);

        $this->expectException(ClockMovedBackwardsException::class);
        $generator->next(new SequenceRequest(3, 5, 0, 16, 4095), $clock);
    }

    public function testFrozenClockTimesOutWithoutPollingTheStoreAgain(): void
    {
        $store = $this->createMock(StoreInterface::class);
        $store->expects(self::once())->method('tryReserve')->with(3, 5, 10, 4095)->willReturn(null);
        $clock = self::createStub(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(10);

        $generator = new StdSequenceGenerator($store);

        $this->expectException(SequenceWaitTimeoutException::class);
        $generator->next(new SequenceRequest(3, 5, 0, 16, 4095), $clock);
    }

    #[RunInSeparateProcess]
    public function testFailsWhenTheMonotonicClockIsUnavailable(): void
    {
        $monotonic = $this->getFunctionMock('C0dec0de\Snowflake\Sequence', 'hrtime');
        $monotonic->expects(self::once())->with(true)->willReturn(false);

        $store = $this->createMock(StoreInterface::class);
        $store->expects(self::once())->method('tryReserve')->with(3, 5, 10, 4095)->willReturn(null);
        $clock = $this->createMock(ClockInterface::class);
        $clock->expects(self::once())->method('msTimestamp')->willReturn(10);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cannot read the monotonic clock.');

        new StdSequenceGenerator($store)->next(new SequenceRequest(3, 5, 0, 16, 4095), $clock);
    }
}
