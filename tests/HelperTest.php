<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test;

use C0dec0de\Snowflake\ClockInterface;
use C0dec0de\Snowflake\Exception\InvalidEpochException;
use C0dec0de\Snowflake\Exception\InvalidSnowflakeIdException;
use C0dec0de\Snowflake\Helper;
use C0dec0de\Snowflake\Sequence\Store\InMemoryStore;
use C0dec0de\Snowflake\Snowflake;
use C0dec0de\Snowflake\Structure\StdStructure;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HelperTest extends TestCase
{
    public function testCanDisassembleA63BitSequenceWithoutLosingPrecision(): void
    {
        $structure = new StdStructure(timestampBits: 0, datacenterBits: 0, workerIdBits: 0, sequenceBits: 63);

        foreach ([PHP_INT_MAX, (string) PHP_INT_MAX, '000' . PHP_INT_MAX] as $id) {
            self::assertSame(PHP_INT_MAX, Helper::disassembleSnowflakeId($id, $structure)['sequence']);
        }
    }

    #[DataProvider('provideInvalidSnowflakeIdCases')]
    public function testInvalidSnowflakeId(int|string $id): void
    {
        $this->expectException(InvalidSnowflakeIdException::class);
        $this->expectExceptionMessage(InvalidSnowflakeIdException::MESSAGE);

        Helper::disassembleSnowflakeId($id);
    }

    /** @return iterable<string, array{int|string}> */
    public static function provideInvalidSnowflakeIdCases(): iterable
    {
        yield 'sign bit set' => [-1];

        yield 'negative decimal' => ['-1'];

        yield 'decimal above PHP_INT_MAX' => ['9223372036854775808'];

        yield 'padded decimal above PHP_INT_MAX' => ['0009223372036854775808'];

        yield 'scientific notation' => ['12e3'];

        yield 'decimal sign' => ['+123'];

        yield 'whitespace' => ['123 '];

        yield 'empty input' => [''];
    }

    #[DataProvider('provideRejectsIdAboveLayoutCases')]
    public function testRejectsIdAboveLayout(int $sequenceBits, int $maxId): void
    {
        $structure = new StdStructure(timestampBits: 0, datacenterBits: 0, workerIdBits: 0, sequenceBits: $sequenceBits);

        self::assertSame($maxId, Helper::disassembleSnowflakeId('000' . $maxId, $structure)['sequence']);
        $this->expectException(InvalidSnowflakeIdException::class);

        Helper::disassembleSnowflakeId($maxId + 1, $structure);
    }

    /** @return iterable<string, array{int, int}> */
    public static function provideRejectsIdAboveLayoutCases(): iterable
    {
        yield 'zero-bit layout' => [0, 0];

        yield 'two-bit layout' => [2, 3];

        yield '62-bit layout' => [62, (1 << 62) - 1];
    }

    #[DataProvider('provideRejectsInvalidLayoutCases')]
    public function testRejectsInvalidLayout(int $timestampBits): void
    {
        $this->expectException(InvalidArgumentException::class);

        Helper::disassembleSnowflakeId(0, new StdStructure(timestampBits: $timestampBits));
    }

    /** @return iterable<string, array{int}> */
    public static function provideRejectsInvalidLayoutCases(): iterable
    {
        yield 'negative field width' => [-1];

        yield 'layout occupies the sign bit' => [42];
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

    #[DataProvider('provideSnowflakeWithCustomEpochCases')]
    public function testSnowflakeWithCustomEpoch(
        string $epoch,
        int $tickMs,
        int $elapsedMs,
        string $datetime,
    ): void {
        $structure = new StdStructure(epochTime: $epoch);
        $clock = self::createStub(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn($tickMs);

        $id = Snowflake::int(
            structure: $structure,
            store: new InMemoryStore(),
            clock: $clock,
            datacenterId: 3,
            workerId: 5,
        );

        $fields = Helper::disassembleSnowflakeId($id, $structure);
        self::assertSame($elapsedMs, $fields['timestamp']);
        self::assertSame($datetime, $fields['datetime']);
    }

    /** @return iterable<string, array{string, int, int, string}> */
    public static function provideSnowflakeWithCustomEpochCases(): iterable
    {
        yield 'ISO 8601 in UTC' => ['2024-01-01T00:00:00+00:00', 1704067200123, 123, '2024-01-01 00:00:00.123000'];

        yield 'ISO 8601 with an offset' => ['2024-01-01T03:00:00+03:00', 1704067200123, 123, '2024-01-01 00:00:00.123000'];

        yield 'negative Unix time' => ['@-1', -1, 999, '1969-12-31 23:59:59.999000'];
    }

    public function testDisassembleRejectsAbsoluteTimestampOverflow(): void
    {
        $structure = new StdStructure(timestampBits: 63, datacenterBits: 0, workerIdBits: 0, sequenceBits: 0);
        $this->expectException(InvalidSnowflakeIdException::class);

        Helper::disassembleSnowflakeId(PHP_INT_MAX, $structure);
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
