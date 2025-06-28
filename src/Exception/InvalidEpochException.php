<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Exception;

use LogicException;
use Throwable;

final class InvalidEpochException extends LogicException
{
    public function __construct(string $message = '', int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct(
            message: $message,
            code: $code,
            previous: $previous,
        );
    }
}
