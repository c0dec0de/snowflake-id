<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test\Sequence\Structure;

use C0dec0de\Snowflake\Structure\StdStructure;
use PHPUnit\Framework\TestCase;

class StdStructureTest extends TestCase
{
    public function testConstants(): void
    {
        self::assertSame(41, StdStructure::TIMESTAMP_BITS);
        self::assertSame(5, StdStructure::DATACENTER_BITS);
        self::assertSame(5, StdStructure::WORKERID_BITS);
        self::assertSame(12, StdStructure::SEQUENCE_BITS);
        self::assertSame('2024-01-01 00:00:00', StdStructure::EPOCH_START_TIME);
    }

    public function testDefaultValuesInstantiation(): void
    {
        $stdStructure = new StdStructure();

        self::assertSame(41, $stdStructure->timestampBits);
        self::assertSame(5, $stdStructure->datacenterBits);
        self::assertSame(5, $stdStructure->workerIdBits);
        self::assertSame(12, $stdStructure->sequenceBits);
        self::assertSame('2024-01-01 00:00:00', $stdStructure->epochTime);
    }

    public function testCustomValuesInstantiation(): void
    {
        $dateTime = '2000-01-01 00:00:00';
        $stdStructure = new StdStructure(
            timestampBits: 1,
            datacenterBits: 2,
            workerIdBits: 3,
            sequenceBits: 4,
            epochTime: $dateTime,
        );

        self::assertSame(1, $stdStructure->timestampBits);
        self::assertSame(2, $stdStructure->datacenterBits);
        self::assertSame(3, $stdStructure->workerIdBits);
        self::assertSame(4, $stdStructure->sequenceBits);
        self::assertSame($dateTime, $stdStructure->epochTime);
    }
}
