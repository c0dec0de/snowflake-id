<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test\Sequence\Store\Redis;

use C0dec0de\Snowflake\Sequence\Store\Redis\PredisAdapter;
use PHPUnit\Framework\TestCase;
use Predis\Client;
use Predis\Command\CommandInterface;
use Predis\Connection\Cluster\RedisCluster;

class PredisAdapterTest extends TestCase
{
    public function testClusterRoutesTheScriptToTheSlotOfThePrefixedKey(): void
    {
        $client = $this->getMockBuilder(Client::class)
            ->setConstructorArgs([['tcp://127.0.0.1:1'], ['cluster' => 'redis', 'prefix' => 'app:']])
            ->onlyMethods(['executeCommand'])
            ->getMock()
        ;
        $connection = $client->getConnection();
        self::assertInstanceOf(RedisCluster::class, $connection);
        $strategy = $connection->getClusterStrategy();
        $keySlot = $strategy->getSlot($client->createCommand('GET', ['node-key']));

        $client->expects(self::once())->method('executeCommand')->willReturnCallback(
            static function (CommandInterface $command) use ($strategy, $keySlot): array {
                self::assertSame('EVAL', $command->getId());
                self::assertSame(['script', 1, 'app:node-key', '10', '4095'], $command->getArguments());
                self::assertNotNull($keySlot);
                self::assertSame($keySlot, $strategy->getSlot($command));

                return ['reserved', '7'];
            },
        );

        self::assertSame(['reserved', '7'], new PredisAdapter($client)->eval('script', 'node-key', ['10', '4095']));
    }
}
