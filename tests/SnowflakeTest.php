<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test;

use C0dec0de\Snowflake\Clock;
use C0dec0de\Snowflake\Exception\DatacenterIdOverflowException;
use C0dec0de\Snowflake\Exception\InvalidEpochException;
use C0dec0de\Snowflake\Exception\MissingNodeConfigurationException;
use C0dec0de\Snowflake\Exception\TimestampOverflowException;
use C0dec0de\Snowflake\Exception\WorkerIdOverflowException;
use C0dec0de\Snowflake\Helper;
use C0dec0de\Snowflake\Sequence\StdSequenceGenerator;
use C0dec0de\Snowflake\Sequence\Store\InMemoryStore;
use C0dec0de\Snowflake\Snowflake;
use C0dec0de\Snowflake\Structure\StdStructure;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use RuntimeException;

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

    public function testThrowsMissingNodeConfigurationException(): void
    {
        $structure = new StdStructure();
        $clock = new Clock();
        $store = new InMemoryStore($clock);
        $generator = new StdSequenceGenerator(
            sequenceBits: $structure->sequenceBits,
            store: $store,
            clock: $clock,
        );

        $reflection = new ReflectionClass(Snowflake::class);
        $constructor = $reflection->getConstructor();

        if ($constructor === null) {
            throw new RuntimeException('Cannot get Snowflake constructor via reflection');
        }

        /** @var Snowflake $instance */
        $instance = $reflection->newInstanceWithoutConstructor();
        $constructor->invoke($instance, $structure, $generator, $clock, null, null);

        $generateMethod = $reflection->getMethod('generate');
        $this->expectException(MissingNodeConfigurationException::class);
        $this->expectExceptionMessage('Datacenter ID and Worker ID must be set.');
        $generateMethod->invoke($instance);
    }
}
