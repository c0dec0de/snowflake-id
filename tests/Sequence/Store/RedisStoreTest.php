<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test\Sequence\Store;

use C0dec0de\Snowflake\Exception\ClockMovedBackwardsException;
use C0dec0de\Snowflake\Sequence\Store\RedisStore;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Predis\Client;
use Predis\Command\CommandInterface;
use RuntimeException;
use UnexpectedValueException;

class RedisStoreTest extends TestCase
{
    public function testReservesWithOneEvalAndOneExplicitKey(): void
    {
        $client = $this->createClientMock();
        $client->expects(self::once())->method('executeCommand')->willReturnCallback(
            static function (CommandInterface $command): array {
                self::assertSame('EVAL', $command->getId());
                self::assertSame([1, 'snowflake:sequence:v2:3:5', '9007199254740993', '9223372036854775807'], \array_slice($command->getArguments(), 1));

                return ['reserved', '9223372036854775807'];
            },
        );

        self::assertSame(PHP_INT_MAX, new RedisStore($client)->tryReserve(3, 5, 9_007_199_254_740_993, PHP_INT_MAX));
    }

    public function testOnlyExhaustionReturnsNull(): void
    {
        $client = $this->createClientMock();
        $client->expects(self::once())->method('executeCommand')->willReturn(['exhausted']);

        self::assertNull(new RedisStore($client)->tryReserve(3, 5, 10, 1));
    }

    public function testReportsClockRollbackUsingTheStoredTick(): void
    {
        $client = $this->createClientMock();
        $client->expects(self::once())->method('executeCommand')->willReturn(['rollback', '11']);

        $this->expectException(ClockMovedBackwardsException::class);
        $this->expectExceptionMessage('The clock moved backwards from 11 to 10 milliseconds.');
        new RedisStore($client)->tryReserve(3, 5, 10, 1);
    }

    public function testRedisExceptionAbortsTheReservation(): void
    {
        $client = $this->createClientMock();
        $client->expects(self::once())->method('executeCommand')->willThrowException(new RuntimeException('connection lost'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Redis did not confirm the Snowflake reservation.');
        new RedisStore($client)->tryReserve(3, 5, 10, 1);
    }

    public function testMalformedResponseCannotBeTreatedAsALostCounter(): void
    {
        $client = $this->createClientMock();
        $client->expects(self::once())->method('executeCommand')->willReturn(['reserved', '9223372036854775808']);

        $this->expectException(UnexpectedValueException::class);
        new RedisStore($client)->tryReserve(3, 5, 10, PHP_INT_MAX);
    }

    #[DataProvider('provideRejectsInvalidReservationWithoutCallingRedisCases')]
    public function testRejectsInvalidReservationWithoutCallingRedis(int $datacenterId, int $workerId, int $maxSequence): void
    {
        $client = $this->createClientMock();
        $client->expects(self::never())->method('executeCommand');

        $this->expectException(InvalidArgumentException::class);

        new RedisStore($client)->tryReserve($datacenterId, $workerId, 10, $maxSequence);
    }

    /** @return iterable<string, array{int, int, int}> */
    public static function provideRejectsInvalidReservationWithoutCallingRedisCases(): iterable
    {
        yield 'negative datacenter ID' => [-1, 5, 1];

        yield 'negative worker ID' => [3, -1, 1];

        yield 'negative sequence limit' => [3, 5, -1];
    }

    /** @param array{string, string} $response */
    #[DataProvider('provideRejectsInconsistentReservationResponseCases')]
    public function testRejectsInconsistentReservationResponse(array $response): void
    {
        $client = $this->createClientMock();
        $client->expects(self::once())->method('executeCommand')->willReturn($response);

        $this->expectException(UnexpectedValueException::class);

        new RedisStore($client)->tryReserve(3, 5, 10, 1);
    }

    /** @return iterable<string, array{array{string, string}}> */
    public static function provideRejectsInconsistentReservationResponseCases(): iterable
    {
        yield 'unknown status' => [['unknown', '1']];

        yield 'negative sequence' => [['reserved', '-1']];

        yield 'sequence above the limit' => [['reserved', '2']];

        yield 'rollback to the current tick' => [['rollback', '10']];
    }

    private function createClientMock(): Client&MockObject
    {
        return $this->getMockBuilder(Client::class)->onlyMethods(['executeCommand'])->getMock();
    }
}
