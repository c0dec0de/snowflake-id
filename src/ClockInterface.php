<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake;

interface ClockInterface
{
    public function msTimestamp(): int;
}
