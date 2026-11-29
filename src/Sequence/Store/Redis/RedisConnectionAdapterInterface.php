<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence\Store\Redis;

interface RedisConnectionAdapterInterface
{
    /** @param list<string> $arguments */
    public function eval(string $script, string $key, array $arguments): mixed;
}
