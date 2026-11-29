<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Exception;

use RuntimeException;

final class SequenceWaitTimeoutException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Timed out waiting for an available Snowflake sequence.');
    }
}
