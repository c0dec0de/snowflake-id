<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence\Store\Redis;

use Redis;
use RedisCluster;

final readonly class RedisAdapter implements RedisConnectionAdapterInterface
{
    public function __construct(private Redis|RedisCluster $client) {}

    public function eval(string $script, string $key, array $arguments): mixed
    {
        return $this->client->eval($script, [$key, ...$arguments], 1);
    }
}
