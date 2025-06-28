<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake;

final class Clock implements ClockInterface
{
    public function msTimestamp(): int
    {
        return (int) (\microtime(true) * 1000);
    }
}
