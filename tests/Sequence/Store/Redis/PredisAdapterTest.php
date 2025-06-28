<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test\Sequence\Store\Redis;

use C0dec0de\Snowflake\Sequence\Store\Redis\PredisAdapter;
use Exception;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Predis\Client as PredisClient;
use stdClass;

class PredisAdapterTest extends TestCase
{
    public function testConstructorThrowsExceptionIfClientIsInvalid(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Expected Predis\Client');

        new PredisAdapter(new stdClass());
    }

    public function testConstructorThrowsIfNotConnected(): void
    {
        $mock = $this->getMockBuilder(PredisClient::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['__call'])
            ->getMock()
        ;

        $mock->expects(self::once())
            ->method('__call')
            ->with('ping', ['PONG'])
            ->willThrowException(new Exception('Dummy exception'))
        ;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Predis client need to be connected');

        new PredisAdapter($mock);
    }

    public function testIsConnected(): void
    {
        $mock = $this->getMockBuilder(PredisClient::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['__call'])
            ->getMock()
        ;

        $mock->method('__call')
            ->willReturnCallback(static function (string $method, array $args) {
                return match ($method) {
                    'ping' => 'PONG',
                    default => throw new Exception('Unexpected value'),
                };
            })
        ;

        $adapter = new PredisAdapter($mock);

        self::assertTrue($adapter->isConnected());
    }

    public function testSetAndGet(): void
    {
        $mock = $this->getMockBuilder(PredisClient::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['__call'])
            ->getMock()
        ;

        $mock->method('__call')
            ->willReturnCallback(static function (string $method, array $args) {
                return match ($method) {
                    'ping' => 'PONG',
                    'set' => 'OK',
                    'get' => '42',
                    default => null,
                };
            })
        ;

        $adapter = new PredisAdapter($mock);

        self::assertTrue($adapter->set(1, 42));
        self::assertSame(42, $adapter->get(1));
    }
}
