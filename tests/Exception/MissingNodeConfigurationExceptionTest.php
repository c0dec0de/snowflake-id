<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test\Exception;

use C0dec0de\Snowflake\Exception\MissingNodeConfigurationException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class MissingNodeConfigurationExceptionTest extends TestCase
{
    public function testPreservesErrorCodeAndCause(): void
    {
        $cause = new RuntimeException('Node configuration is unavailable.');
        $exception = new MissingNodeConfigurationException(7, $cause);

        self::assertSame('Datacenter ID and Worker ID must be set.', $exception->getMessage());
        self::assertSame(7, $exception->getCode());
        self::assertSame($cause, $exception->getPrevious());
    }
}
