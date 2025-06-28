<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test\Sequence\Store\Redis;

use C0dec0de\Snowflake\Sequence\Store\Redis\RedisAdapter;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Redis;
use stdClass;

class RedisAdapterTest extends TestCase
{
    public function testConstructorThrowsExceptionIfClientIsInvalid(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Expected \Redis');

        new RedisAdapter(new stdClass());
    }

    public function testConstructorThrowsIfNotConnected(): void
    {
        $mock = $this->getMockBuilder(Redis::class)
            ->onlyMethods(['isConnected'])
            ->getMock()
        ;

        $mock->expects(self::once())
            ->method('isConnected')
            ->willReturn(false)
        ;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Redis client need to be connected');

        new RedisAdapter($mock);
    }

    public function testIsConnected(): void
    {
        $mock = $this->getMockBuilder(Redis::class)
            ->onlyMethods(['isConnected'])
            ->getMock()
        ;

        $mock->expects(self::atLeastOnce())
            ->method('isConnected')
            ->willReturn(true)
        ;

        $adapter = new RedisAdapter($mock);
        self::assertTrue($adapter->isConnected());
    }

    public function testSetAndGet(): void
    {
        $mock = $this->getMockBuilder(Redis::class)
            ->onlyMethods(['isConnected', 'set', 'get'])
            ->getMock()
        ;

        $mock->method('isConnected')
            ->willReturn(true)
        ;

        $mock->method('set')
            ->willReturn(true)
        ;

        $mock->method('get')
            ->willReturn('42')
        ;

        $adapter = new RedisAdapter($mock);

        self::assertTrue($adapter->set(1, 42));
        self::assertSame(42, $adapter->get(1));
    }
}
