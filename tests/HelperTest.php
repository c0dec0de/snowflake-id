<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test;

use C0dec0de\Snowflake\Exception\InvalidEpochException;
use C0dec0de\Snowflake\Exception\InvalidSnowflakeIdException;
use C0dec0de\Snowflake\Helper;
use C0dec0de\Snowflake\Structure\StdStructure;
use PHPUnit\Framework\TestCase;

class HelperTest extends TestCase
{
    public function testInvalidSnowflakeId(): void
    {
        $this->expectException(InvalidSnowflakeIdException::class);
        $this->expectExceptionMessage(InvalidSnowflakeIdException::MESSAGE);

        $result = Helper::disassembleSnowflakeId('19530277777777777e');
    }

    public function testInvalidEpoch(): void
    {
        $epochString = 'invalid epoch';
        $stdStructureWithInvalidEpoch = new StdStructure(epochTime: $epochString);

        $this->expectException(InvalidEpochException::class);
        $this->expectExceptionMessage(
            \sprintf('Cannot create DateTimeImmutable from epoch "%s"', $epochString),
        );

        $result = Helper::disassembleSnowflakeId(
            snowflakeId: 195302773577621504,
            structure: $stdStructureWithInvalidEpoch,
        );
    }

    public function testDisassembleStdStructuredSnowflake(): void
    {
        $snowflake = '195302773577621504';
        $expectedTimestamp = 46563809770;
        $expectedDatetime = '2025-06-22 22:23:29.770000';
        $expectedDatacenterId = 31;
        $expectedWorkerId = 2;
        $expectedSequence = 0;

        $disassembledSnowflake = Helper::disassembleSnowflakeId($snowflake);
        self::assertSame($expectedTimestamp, $disassembledSnowflake['timestamp']);
        self::assertSame($expectedDatetime, $disassembledSnowflake['datetime']);
        self::assertSame($expectedDatacenterId, $disassembledSnowflake['datacenter_id']);
        self::assertSame($expectedWorkerId, $disassembledSnowflake['worker_id']);
        self::assertSame($expectedSequence, $disassembledSnowflake['sequence']);
        self::assertSame(63, $disassembledSnowflake['total_bits']);
    }

    //
    //    public function testMsTimestampIncreases(): void
    //    {
    //        $first = Helper::msTimestamp();
    //        usleep(1000);
    //        $second  = Helper::msTimestamp();
    //        $this->assertGreaterThan($first, $second);
    //    }
    //
    //    public function testMsTimestampRoughlyMatchesMicrotime(): void
    //    {
    //        $expected = (int)(microtime(true) * 1000);
    //        $actual = Helper::msTimestamp();
    //        $this->assertSame($expected, $actual);
    //    }
}
