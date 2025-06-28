<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Exception;

use LogicException;
use Throwable;

final class TimestampOverflowException extends LogicException
{
    private const string MESSAGE = 'The current time minus the start time has exceeded the allowed limit of %d. Consider resetting the start time to resolve this issue.';

    public function __construct(int $timestampBits, int $code = 0, ?Throwable $previous = null)
    {
        $message = \sprintf(self::MESSAGE, $timestampBits);

        parent::__construct(
            message: $message,
            code: $code,
            previous: $previous,
        );
    }
}
