<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test\Sequence;

use C0dec0de\Snowflake\Sequence\SequenceRequest;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SequenceRequestTest extends TestCase
{
    #[DataProvider('provideRejectsInvalidRequestCases')]
    public function testRejectsInvalidRequest(int $datacenterId, int $workerId, int $timestampBits, int $maxSequence): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SequenceRequest($datacenterId, $workerId, 0, $timestampBits, $maxSequence);
    }

    /** @return iterable<string, array{int, int, int, int}> */
    public static function provideRejectsInvalidRequestCases(): iterable
    {
        yield 'negative datacenter ID' => [-1, 5, 16, 4095];

        yield 'negative worker ID' => [3, -1, 16, 4095];

        yield 'negative timestamp width' => [3, 5, -1, 4095];

        yield 'timestamp width beyond 63 bits' => [3, 5, 64, 4095];

        yield 'negative sequence limit' => [3, 5, 16, -1];
    }
}
