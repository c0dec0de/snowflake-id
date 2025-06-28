<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Exception;

use LogicException;
use Throwable;

final class MissingNodeConfigurationException extends LogicException
{
    private const string MESSAGE = 'Datacenter ID and Worker ID must be set.';

    public function __construct(int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct(
            message: self::MESSAGE,
            code: $code,
            previous: $previous,
        );
    }
}
