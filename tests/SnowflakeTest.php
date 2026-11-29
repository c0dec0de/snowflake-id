<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test;

use C0dec0de\Snowflake\ClockInterface;
use C0dec0de\Snowflake\Exception\ClockMovedBackwardsException;
use C0dec0de\Snowflake\Exception\DatacenterIdOverflowException;
use C0dec0de\Snowflake\Exception\InvalidEpochException;
use C0dec0de\Snowflake\Exception\TimestampOverflowException;
use C0dec0de\Snowflake\Exception\WorkerIdOverflowException;
use C0dec0de\Snowflake\Helper;
use C0dec0de\Snowflake\Sequence\SequenceGeneratorInterface;
use C0dec0de\Snowflake\Sequence\SequenceRequest;
use C0dec0de\Snowflake\Sequence\SequenceReservation;
use C0dec0de\Snowflake\Sequence\Store\InMemoryStore;
use C0dec0de\Snowflake\Snowflake;
use C0dec0de\Snowflake\Structure\StdStructure;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

class SnowflakeTest extends TestCase
{
    public function testSnowflakeStructure(): void
    {
        $structure = new StdStructure();
        $maxDatacenter = -1 ^ (-1 << $structure->datacenterBits);
        $maxWorkerId = -1 ^ (-1 << $structure->workerIdBits);

        $dataCenterId = \random_int(0, $maxDatacenter);
        $workerId = \random_int(0, $maxWorkerId);

        $snowflake = Snowflake::int(
            structure: $structure,
            datacenterId: $dataCenterId,
            workerId: $workerId,
        );

        $now = new DateTimeImmutable(timezone: new DateTimeZone('UTC'));

        $disassembledSnowflake = Helper::disassembleSnowflakeId($snowflake);
        $snowflakeDt = new DateTimeImmutable($disassembledSnowflake['datetime']);

        $expectedBits = (
            $structure->timestampBits
                + $structure->datacenterBits
                + $structure->workerIdBits
                + $structure->sequenceBits
        );

        self::assertSame($dataCenterId, $disassembledSnowflake['datacenter_id']);
        self::assertSame($workerId, $disassembledSnowflake['worker_id']);
        self::assertTrue($now->format('Y-m-d H:i') === $snowflakeDt->format('Y-m-d H:i'));
        self::assertSame(0, $disassembledSnowflake['sequence']);
        self::assertSame($expectedBits, $disassembledSnowflake['total_bits']);
    }

    public function testSnowflakeStructureWithoutDataCenterAndWorkerIds(): void
    {
        $structure = new StdStructure();
        $maxDatacenter = -1 ^ (-1 << $structure->datacenterBits);
        $maxWorkerId = -1 ^ (-1 << $structure->workerIdBits);

        $snowflake = Snowflake::string(
            structure: $structure,
        );

        $now = new DateTimeImmutable(timezone: new DateTimeZone('UTC'));

        $disassembledSnowflake = Helper::disassembleSnowflakeId($snowflake);
        $snowflakeDt = new DateTimeImmutable($disassembledSnowflake['datetime']);

        $expectedBits = (
            $structure->timestampBits
            + $structure->datacenterBits
            + $structure->workerIdBits
            + $structure->sequenceBits
        );

        self::assertLessThanOrEqual($maxDatacenter, $disassembledSnowflake['datacenter_id']);
        self::assertLessThanOrEqual($maxWorkerId, $disassembledSnowflake['worker_id']);
        self::assertTrue($now->format('Y-m-d H:i') === $snowflakeDt->format('Y-m-d H:i'));
        self::assertSame(0, $disassembledSnowflake['sequence']);
        self::assertSame($expectedBits, $disassembledSnowflake['total_bits']);
    }

    public function testInvalidEpochInStructure(): void
    {
        $epochString = 'invalid epoch';
        $stdStructureWithInvalidEpoch = new StdStructure(epochTime: $epochString);

        $this->expectException(InvalidEpochException::class);
        $this->expectExceptionMessage(
            \sprintf('Invalid epoch format: %s', $epochString),
        );

        $snowflake = Snowflake::string(
            structure: $stdStructureWithInvalidEpoch,
        );
    }

    public function testRelativeEpochCannotChangeTheMeaningOfAnIssuedId(): void
    {
        $this->expectException(InvalidEpochException::class);

        Snowflake::int(structure: new StdStructure(epochTime: 'today'));
    }

    #[DataProvider('provideRejectsEpochOutsideMillisecondRangeCases')]
    public function testRejectsEpochOutsideMillisecondRange(string $epoch): void
    {
        $clock = $this->createMock(ClockInterface::class);
        $clock->expects(self::never())->method('msTimestamp');

        $this->expectException(InvalidEpochException::class);
        $this->expectExceptionMessage('The epoch is outside the supported millisecond range.');

        Snowflake::int(structure: new StdStructure(epochTime: $epoch), clock: $clock);
    }

    /** @return iterable<string, array{string}> */
    public static function provideRejectsEpochOutsideMillisecondRangeCases(): iterable
    {
        yield 'above the maximum' => ['@9223372036854776'];

        yield 'below the minimum' => ['@-9223372036854776'];
    }

    public function testInvalidEpochAfterCurrentTIme(): void
    {
        $epochString = new DateTimeImmutable(timezone: new DateTimeZone('UTC'))
            ->modify('+1 day')
            ->format('Y-m-d H:i:s')
        ;

        $stdStructureWithInvalidEpoch = new StdStructure(epochTime: $epochString);

        $this->expectException(InvalidEpochException::class);
        $this->expectExceptionMessage('The epoch cannot start after current time');

        $snowflake = Snowflake::string(
            structure: $stdStructureWithInvalidEpoch,
        );
    }

    public function testTimestampOverflowException(): void
    {
        $stdStructureWithLoweredTimestampBits = new StdStructure(
            timestampBits: 1,
        );

        $this->expectException(TimestampOverflowException::class);
        $this->expectExceptionMessage(
            \sprintf(
                'The current time minus the start time has exceeded the allowed limit of %d. Consider resetting the start time to resolve this issue.',
                $stdStructureWithLoweredTimestampBits->timestampBits,
            ),
        );

        $snowflake = Snowflake::string(
            structure: $stdStructureWithLoweredTimestampBits,
        );
    }

    public function testSequenceOverflowUsesTheNextMillisecond(): void
    {
        $tick = 1704067200123;
        $ticks = \array_fill(0, 4097, $tick);
        $ticks[] = $tick + 1;
        $ticks[] = $tick + 1;

        $clock = self::createStub(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(...$ticks);
        $store = new InMemoryStore();
        $generate = static fn (): int => Snowflake::int(store: $store, clock: $clock, datacenterId: 3, workerId: 5);

        $ids = [];
        for ($index = 0; $index < 4096; ++$index) {
            $ids[] = $generate();
        }

        $nextId = $generate();
        $fields = Helper::disassembleSnowflakeId($nextId);

        self::assertCount(4096, \array_unique($ids));
        self::assertGreaterThan($ids[4095], $nextId);
        self::assertSame(124, $fields['timestamp']);
        self::assertSame(0, $fields['sequence']);
        self::assertSame(1, Helper::disassembleSnowflakeId($generate())['sequence']);
    }

    public function testClockRollbackIsRejectedAndGenerationCanResume(): void
    {
        $initialTick = 1704067200123;
        $latestTick = $initialTick + 2000;
        $clock = self::createStub(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn($initialTick, $latestTick, $initialTick, $initialTick, $latestTick);
        $store = new InMemoryStore();
        $generate = static fn (): int => Snowflake::int(store: $store, clock: $clock, datacenterId: 3, workerId: 5);

        $generate();
        $generate();

        try {
            $generate();
            self::fail('Expected the clock rollback to be rejected.');
        } catch (ClockMovedBackwardsException $exception) {
            self::assertSame(
                \sprintf('The clock moved backwards from %d to %d milliseconds.', $latestTick, $initialTick),
                $exception->getMessage(),
            );
        }

        self::assertSame(1, Helper::disassembleSnowflakeId($generate())['sequence']);
    }

    public function testTimestampOverflowDuringWaitDoesNotReserveASequence(): void
    {
        $lastValidTick = 1704067200001;
        $nextTick = $lastValidTick + 1;
        $clock = self::createStub(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn($lastValidTick, $lastValidTick, $nextTick);
        $store = new InMemoryStore();
        $structure = new StdStructure(timestampBits: 1, sequenceBits: 0);
        $generate = static fn (): int => Snowflake::int(
            structure: $structure,
            store: $store,
            clock: $clock,
            datacenterId: 3,
            workerId: 5,
        );

        $generate();

        try {
            $generate();
            self::fail('Expected the timestamp outside the bit range to be rejected.');
        } catch (TimestampOverflowException) {
            self::assertSame(0, $store->tryReserve(3, 5, $nextTick, 0));
        }
    }

    #[RunInSeparateProcess]
    public function testDefaultStoreAndNodeAreReusedWithinThePhpExecution(): void
    {
        $clock = self::createStub(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(1704067200123);

        $first = Snowflake::int(clock: $clock);
        $second = Snowflake::int(clock: $clock);

        self::assertSame($first + 1, $second);
    }

    public function testStandardIdEncodingMatchesTheExistingFormat(): void
    {
        $clock = self::createStub(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(1704067200123);
        $store = new InMemoryStore();

        self::assertSame(516313088, Snowflake::int(store: $store, clock: $clock, datacenterId: 3, workerId: 5));
        self::assertSame('516313089', Snowflake::string(store: $store, clock: $clock, datacenterId: 3, workerId: 5));
    }

    public function testLayoutCannotUseTheSignBit(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Snowflake field widths must be non-negative and use at most 63 bits in total.');

        Snowflake::int(structure: new StdStructure(timestampBits: 42));
    }

    public function testTimestampDifferenceCannotOverflowAnInteger(): void
    {
        $clock = self::createStub(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(PHP_INT_MAX);
        $structure = new StdStructure(
            timestampBits: 63,
            datacenterBits: 0,
            workerIdBits: 0,
            sequenceBits: 0,
            epochTime: '1969-12-31 23:59:59',
        );

        $this->expectException(TimestampOverflowException::class);

        Snowflake::int(structure: $structure, clock: $clock);
    }

    public function testCustomGeneratorSequenceCannotOverwriteOtherFields(): void
    {
        $generator = self::createStub(SequenceGeneratorInterface::class);
        $generator->method('next')->willReturn(new SequenceReservation(1704067200123, 4096));

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('The sequence must be between 0 and 4095.');

        Snowflake::int(generator: $generator, datacenterId: 3, workerId: 5);
    }

    public function testCustomGeneratorCanUseDifferentParameterNames(): void
    {
        $clock = self::createStub(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(1704067200123);
        $generator = new class implements SequenceGeneratorInterface {
            public function next(SequenceRequest $parameters, ClockInterface $timeSource): SequenceReservation
            {
                $nextTimestamp = $timeSource->msTimestamp() + 1;
                $parameters->elapsedMilliseconds($nextTimestamp);

                return new SequenceReservation($nextTimestamp, 7);
            }
        };

        $id = Snowflake::int(generator: $generator, clock: $clock, datacenterId: 3, workerId: 5);
        $fields = Helper::disassembleSnowflakeId($id);

        self::assertSame(124, $fields['timestamp']);
        self::assertSame(7, $fields['sequence']);
    }

    public function testDatacenterIdExceedsLimit(): void
    {
        $structure = new StdStructure();
        $datacenterId = \random_int(100000, 999999);
        $maxDatacenter = -1 ^ (-1 << $structure->datacenterBits);
        $this->expectException(DatacenterIdOverflowException::class);
        $this->expectExceptionMessage(
            \sprintf('Datacenter ID %d must not exceed %d', $datacenterId, $maxDatacenter),
        );

        $snowflake = Snowflake::int(
            datacenterId: $datacenterId,
        );
    }

    public function testWorkerIdExceedsLimit(): void
    {
        $structure = new StdStructure();
        $workerId = \random_int(100000, 999999);
        $maxWorkerId = -1 ^ (-1 << $structure->datacenterBits);
        $this->expectException(WorkerIdOverflowException::class);
        $this->expectExceptionMessage(
            \sprintf('Worker ID %d must not exceed %d', $workerId, $maxWorkerId),
        );

        $snowflake = Snowflake::int(
            workerId: $workerId,
        );
    }

    public function testNegativeDatacenterIdIsRejected(): void
    {
        $this->expectException(DatacenterIdOverflowException::class);
        $this->expectExceptionMessage('Datacenter ID -1 must be non-negative');

        Snowflake::string(datacenterId: -1);
    }

    public function testNegativeWorkerIdIsRejected(): void
    {
        $this->expectException(WorkerIdOverflowException::class);
        $this->expectExceptionMessage('Worker ID -1 must be non-negative');

        Snowflake::int(workerId: -1);
    }
}
