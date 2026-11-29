<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test\Sequence\Store;

use C0dec0de\Snowflake\ClockInterface;
use C0dec0de\Snowflake\Exception\ClockMovedBackwardsException;
use C0dec0de\Snowflake\Sequence\Store\RedisStore;
use C0dec0de\Snowflake\Snowflake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Predis\Client;
use Redis;
use RedisCluster;
use RuntimeException;

class RedisIntegrationTest extends TestCase
{
    #[DataProvider('provideRedisClients')]
    public function testGeneratesAndReservesWithExactIntegers(bool $usePhpRedis, bool $useCluster): void
    {
        $client = $this->connect($usePhpRedis, $useCluster);
        $store = new RedisStore($client);
        $clock = self::createStub(ClockInterface::class);
        $clock->method('msTimestamp')->willReturn(1704067200123);

        self::assertSame(516313088, Snowflake::int(store: $store, clock: $clock, datacenterId: 3, workerId: 5));
        self::assertSame(516313089, Snowflake::int(store: $store, clock: $clock, datacenterId: 3, workerId: 5));

        self::assertSame(0, $store->tryReserve(3, 6, PHP_INT_MIN, 0));
        self::assertNull($store->tryReserve(3, 6, PHP_INT_MIN, 0));
        self::assertSame(0, $store->tryReserve(3, 6, PHP_INT_MIN + 1, 0));
        self::assertSame(0, $store->tryReserve(4, 6, PHP_INT_MIN, 0));

        $key = 'snowflake:sequence:v2:3:7';
        $tick = 9_007_199_254_740_993;
        $client->hset($key, 'tick', (string) $tick);
        $client->hset($key, 'sequence', (string) (PHP_INT_MAX - 1));
        self::assertSame(PHP_INT_MAX, $store->tryReserve(3, 7, $tick, PHP_INT_MAX));
        self::assertNull($store->tryReserve(3, 7, $tick, PHP_INT_MAX));

        $this->expectException(ClockMovedBackwardsException::class);
        $store->tryReserve(3, 7, $tick - 1, PHP_INT_MAX);
    }

    #[DataProvider('provideRedisClients')]
    public function testInvalidRedisStateDoesNotResetTheCounter(bool $usePhpRedis, bool $useCluster): void
    {
        $client = $this->connect($usePhpRedis, $useCluster);
        $key = 'snowflake:sequence:v2:3:5';
        $client->hset($key, 'tick', '10');

        try {
            new RedisStore($client)->tryReserve(3, 5, 11, 4095);
            self::fail('Expected an error for incomplete Redis state.');
        } catch (RuntimeException) {
            self::assertSame(1, $client->hlen($key));
            self::assertSame('10', $client->hget($key, 'tick'));
        }
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function provideRedisClients(): iterable
    {
        yield 'Predis standalone' => [false, false];

        yield 'Predis cluster' => [false, true];

        yield 'phpredis standalone' => [true, false];

        yield 'phpredis cluster' => [true, true];
    }

    #[DataProvider('provideConcurrentIssuersDoNotRepeatIdsCases')]
    public function testConcurrentIssuersDoNotRepeatIds(bool $useCluster): void
    {
        $ports = $this->ports($useCluster);
        if (!\function_exists('proc_open')) {
            self::markTestSkipped('Starting independent PHP issuers requires proc_open.');
        }

        $script = <<<'PHP'
            require 'vendor/autoload.php';

            [$script, $ports, $prefix] = $argv;
            $seeds = array_map(
                static fn (string $port): array => [
                    'host' => '127.0.0.1', 'port' => (int) $port, 'timeout' => 2, 'read_write_timeout' => 2,
                ],
                explode(',', $ports),
            );
            $client = count($seeds) === 1
                ? new Predis\Client($seeds[0], ['prefix' => $prefix])
                : new Predis\Client($seeds, ['cluster' => 'redis', 'prefix' => $prefix]);
            $store = new C0dec0de\Snowflake\Sequence\Store\RedisStore($client);
            $clock = new class implements C0dec0de\Snowflake\ClockInterface {
                public function msTimestamp(): int { return 1704067200123; }
            };
            for ($index = 0; $index < 128; ++$index) {
                echo C0dec0de\Snowflake\Snowflake::int(store: $store, clock: $clock, datacenterId: 3, workerId: 5), PHP_EOL;
            }
            PHP;
        $prefix = 'snowflake-concurrency:' . \bin2hex(\random_bytes(8)) . ':';
        $command = [PHP_BINARY, '-r', $script, $ports, $prefix];
        $descriptors = [1 => ['pipe', 'w']];
        $workers = [];
        $ids = [];

        try {
            for ($index = 0; $index < 4; ++$index) {
                $worker = \proc_open($command, $descriptors, $pipes, \dirname(__DIR__, 3));
                self::assertIsResource($worker);
                $workers[] = [$worker, $pipes[1]];
            }

            while ($workers !== []) {
                [$worker, $output] = \array_pop($workers);
                $result = \stream_get_contents($output);
                \fclose($output);
                self::assertSame(0, \proc_close($worker), (string) $result);
                self::assertIsString($result);

                foreach (\explode(PHP_EOL, $result, -1) as $id) {
                    $ids[] = (int) $id;
                }
            }
        } finally {
            foreach ($workers as [$worker, $output]) {
                \fclose($output);
                \proc_terminate($worker);
                \proc_close($worker);
            }
        }

        \sort($ids);
        self::assertSame(\range(516313088, 516313599), $ids);
    }

    /** @return iterable<string, array{bool}> */
    public static function provideConcurrentIssuersDoNotRepeatIdsCases(): iterable
    {
        yield 'standalone' => [false];

        yield 'cluster' => [true];
    }

    private function connect(bool $usePhpRedis, bool $useCluster): Client|Redis|RedisCluster
    {
        $ports = $this->ports($useCluster);

        if ($usePhpRedis && !\extension_loaded('redis')) {
            self::markTestSkipped('The phpredis extension is required for this test.');
        }

        $prefix = 'snowflake-integration:' . \bin2hex(\random_bytes(8)) . ':';
        if ($useCluster) {
            $seeds = \array_map(static fn (string $port): string => '127.0.0.1:' . $port, \explode(',', $ports));
            if (!$usePhpRedis) {
                return new Client($seeds, ['cluster' => 'redis', 'prefix' => $prefix]);
            }

            $client = new RedisCluster(null, $seeds, 2.0, 2.0);
            self::assertTrue($client->setOption(Redis::OPT_PREFIX, $prefix));

            return $client;
        }

        if (!$usePhpRedis) {
            return new Client(['host' => '127.0.0.1', 'port' => (int) $ports], ['prefix' => $prefix]);
        }

        $client = new Redis();
        self::assertTrue($client->connect('127.0.0.1', (int) $ports, 2.0));
        self::assertTrue($client->setOption(Redis::OPT_PREFIX, $prefix));

        return $client;
    }

    private function ports(bool $useCluster): string
    {
        $ports = \getenv($useCluster ? 'SNOWFLAKE_REDIS_CLUSTER_PORTS' : 'SNOWFLAKE_REDIS_PORT');
        if ($ports === false || $ports === '') {
            self::markTestSkipped('Set the Redis ports to run tests against dedicated Redis instances.');
        }

        return $ports;
    }
}
