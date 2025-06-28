<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test\Sequence;

use C0dec0de\Snowflake\ClockInterface;
use C0dec0de\Snowflake\Sequence\StdSequenceGenerator;
use C0dec0de\Snowflake\Sequence\Store\StoreInterface;
use Mockery;
use PHPUnit\Framework\TestCase;

class StdSequenceGeneratorTest extends TestCase
{
    public function testSuccessNext(): void
    {
        $tick = 1;
        $sequenceBits = 12;
        $currentSequence = \random_int(0, 4000);
        $expectedSequence = $currentSequence + 1;

        $store = Mockery::mock(StoreInterface::class);
        $store->shouldReceive('get')
            ->once()
            ->with($tick)
            ->andReturn($currentSequence)
        ;

        $store->shouldReceive('set')
            ->once()
            ->with($tick, $expectedSequence)
        ;

        $clock = $this->createMock(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(1750627216191);

        $generator = new StdSequenceGenerator(
            sequenceBits: $sequenceBits,
            store: $store,
            clock: $clock,
        );
        $result = $generator->next($tick);

        self::assertSame($currentSequence, $result);
    }

    public function testSuccessSequenceOverflowPass(): void
    {
        $tick = 1;
        $sequenceBits = 12;
        $maxSequenceLength = -1 ^ (-1 << $sequenceBits);

        $currentSequence = $maxSequenceLength + 1;
        $expectedSequence = 1;

        $store = Mockery::mock(StoreInterface::class);
        $store->shouldReceive('get')
            ->withAnyArgs()
            ->andReturn($currentSequence, $expectedSequence)
        ;

        $store->shouldReceive('set')
            ->withAnyArgs()
            ->never()
        ;

        $clock = $this->createMock(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(1750627216191);

        $generator = new StdSequenceGenerator(
            sequenceBits: $sequenceBits,
            store: $store,
            clock: $clock,
        );
        $result = $generator->next($tick);

        self::assertSame($expectedSequence, $result);
    }
}
