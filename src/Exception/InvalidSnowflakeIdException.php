<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Exception;

use Exception;

final class InvalidSnowflakeIdException extends Exception
{
    public const string MESSAGE = 'Snowflake ID is invalid';

    public function __construct()
    {
        parent::__construct(
            self::MESSAGE,
        );
    }
}
