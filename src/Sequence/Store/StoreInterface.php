<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence\Store;

interface StoreInterface
{
    public function get(int $tick): int;

    public function set(int $tick, int $value): void;
}
