<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence\Store\Redis;

use C0dec0de\Snowflake\Sequence\Store\RedisStore;
use InvalidArgumentException;
use Redis;

final class RedisAdapter implements RedisConnectionAdapterInterface
{
    private Redis $client;

    public function __construct(object $client)
    {
        if (!$client instanceof Redis) {
            throw new InvalidArgumentException('Expected \Redis');
        }

        $this->client = $client;

        if ($this->isConnected() === false) {
            throw new InvalidArgumentException('Redis client need to be connected');
        }
    }

    public function isConnected(): bool
    {
        return $this->client->isConnected();
    }

    public function set(int $key, int $value): bool
    {
        /** @var bool $isSet */
        $isSet = $this->client->set(
            key: (string) $key,
            value: $value,
            options: ['ex' => RedisStore::KEY_TTL],
        );

        return $isSet;
    }

    public function get(int $key): int
    {
        $value = $this->client->get((string) $key);

        return \is_numeric($value) ? (int) $value : 0;
    }
}
