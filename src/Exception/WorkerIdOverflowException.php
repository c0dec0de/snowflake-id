<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Exception;

use InvalidArgumentException;

final class WorkerIdOverflowException extends InvalidArgumentException
{
    public function __construct(int $maxWorkerId, int $actualWorkerId)
    {
        parent::__construct(
            \sprintf('Worker ID %d must not exceed %d', $actualWorkerId, $maxWorkerId),
        );
    }
}
