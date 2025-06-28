<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test\Sequence\Store;

use C0dec0de\Snowflake\Sequence\Store\RedisStore;
use PHPUnit\Framework\TestCase;
use Predis\Client as PredisClient;
use Redis;

class RedisStoreTest extends TestCase
{
    public function testSuccessSetGetWithRedisAdapter(): void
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
            ->willReturn('2')
        ;

        $redisStore = new RedisStore($mock);

        $redisStore->set(1, 2);
        $value = $redisStore->get(1);
        self::assertSame(2, $value);
    }

    public function testSuccessSetGetWithPredisAdapter(): void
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
                    'get' => '2',
                    default => null,
                };
            })
        ;

        $redisStore = new RedisStore($mock);

        $redisStore->set(1, 2);
        $value = $redisStore->get(1);
        self::assertSame(2, $value);
    }
}
