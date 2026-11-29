<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Exception;

use InvalidArgumentException;

final class DatacenterIdOverflowException extends InvalidArgumentException
{
    public function __construct(int $maxDatacenterId, int $actualDatacenterId)
    {
        parent::__construct(
            $actualDatacenterId < 0
                ? \sprintf('Datacenter ID %d must be non-negative', $actualDatacenterId)
                : \sprintf('Datacenter ID %d must not exceed %d', $actualDatacenterId, $maxDatacenterId),
        );
    }
}
