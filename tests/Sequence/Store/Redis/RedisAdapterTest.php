<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test\Sequence\Store\Redis;

use C0dec0de\Snowflake\Sequence\Store\Redis\RedisAdapter;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Redis;
use RedisCluster;

#[RequiresPhpExtension('redis')]
class RedisAdapterTest extends TestCase
{
    public function testExecutesAOneKeyScriptWithPhpRedis(): void
    {
        $client = $this->createMock(Redis::class);
        $client->expects(self::once())->method('eval')
            ->with('script', ['node-key', '10', '4095'], 1)
            ->willReturn(['reserved', '7'])
        ;

        self::assertSame(['reserved', '7'], new RedisAdapter($client)->eval('script', 'node-key', ['10', '4095']));
    }

    public function testExecutesAOneKeyScriptWithPhpRedisCluster(): void
    {
        $client = $this->createMock(RedisCluster::class);
        $client->expects(self::once())->method('eval')
            ->with('script', ['node-key', '10', '4095'], 1)
            ->willReturn(['reserved', '7'])
        ;

        self::assertSame(['reserved', '7'], new RedisAdapter($client)->eval('script', 'node-key', ['10', '4095']));
    }
}
