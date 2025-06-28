<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence\Store;

use C0dec0de\Snowflake\Sequence\Store\Redis\PredisAdapter;
use C0dec0de\Snowflake\Sequence\Store\Redis\RedisAdapter;
use C0dec0de\Snowflake\Sequence\Store\Redis\RedisConnectionAdapterInterface;
use Predis\Client as PredisClient;
use Redis;

final class RedisStore implements StoreInterface
{
    public const int KEY_TTL = 120;

    private RedisConnectionAdapterInterface $redisAdapter;

    public function __construct(PredisClient|Redis $client)
    {
        if ($client instanceof Redis) {
            $this->redisAdapter = new RedisAdapter($client);
        } else {
            $this->redisAdapter = new PredisAdapter($client);
        }
    }

    public function get(int $tick): int
    {
        return $this->redisAdapter->get($tick);
    }

    public function set(int $tick, int $value): void
    {
        $this->redisAdapter->set($tick, $value);
    }
}
