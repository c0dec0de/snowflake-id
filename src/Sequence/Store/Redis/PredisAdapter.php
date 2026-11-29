<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence\Store\Redis;

use Predis\Client as PredisClient;

final readonly class PredisAdapter implements RedisConnectionAdapterInterface
{
    public function __construct(private PredisClient $client) {}

    public function eval(string $script, string $key, array $arguments): mixed
    {
        return $this->client->eval($script, 1, $key, ...$arguments);
    }
}
