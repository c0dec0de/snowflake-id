<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence\Store\Redis;

interface RedisConnectionAdapterInterface
{
    public function __construct(object $client);

    public function isConnected(): bool;

    public function set(int $key, int $value): bool;

    public function get(int $key): int;
}
