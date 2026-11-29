<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Exception;

use RuntimeException;

final class ClockMovedBackwardsException extends RuntimeException
{
    public function __construct(int $lastTick, int $currentTick)
    {
        parent::__construct(\sprintf('The clock moved backwards from %d to %d milliseconds.', $lastTick, $currentTick));
    }
}
