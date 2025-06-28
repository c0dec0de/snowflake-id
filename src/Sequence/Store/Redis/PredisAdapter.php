<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence\Store\Redis;

use C0dec0de\Snowflake\Sequence\Store\RedisStore;
use InvalidArgumentException;
use Predis\Client as PredisClient;
use Throwable;

final class PredisAdapter implements RedisConnectionAdapterInterface
{
    private PredisClient $client;

    public function __construct(object $client)
    {
        if (!$client instanceof PredisClient) {
            throw new InvalidArgumentException('Expected Predis\Client');
        }

        $this->client = $client;
        if ($this->isConnected() === false) {
            throw new InvalidArgumentException('Predis client need to be connected');
        }
    }

    public function isConnected(): bool
    {
        try {
            return $this->client->ping('PONG') === 'PONG';
        } catch (Throwable) {
            return false;
        }
    }

    public function set(int $key, int $value): bool
    {
        $response = $this->client->set(
            key: (string) $key,
            value: $value,
            expireResolution: 'EX',
            expireTTL: RedisStore::KEY_TTL,
        );

        return $response !== null;
    }

    public function get(int $key): int
    {
        $value = $this->client->get((string) $key);

        return \is_numeric($value) ? (int) $value : 0;
    }
}
