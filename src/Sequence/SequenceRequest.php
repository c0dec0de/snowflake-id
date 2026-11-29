<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence;

use C0dec0de\Snowflake\Exception\InvalidEpochException;
use C0dec0de\Snowflake\Exception\TimestampOverflowException;
use InvalidArgumentException;

final readonly class SequenceRequest
{
    private int $lastTick;

    public function __construct(
        public int $datacenterId,
        public int $workerId,
        private int $epochMs,
        private int $timestampBits,
        public int $maxSequence,
    ) {
        if ($datacenterId < 0 || $workerId < 0 || $maxSequence < 0 || $timestampBits < 0 || $timestampBits > 63) {
            throw new InvalidArgumentException('Invalid Snowflake sequence request.');
        }

        $maxElapsed = -1 ^ (-1 << $timestampBits);
        $this->lastTick = $epochMs <= PHP_INT_MAX - $maxElapsed ? $epochMs + $maxElapsed : PHP_INT_MAX;
    }

    public function elapsedMilliseconds(int $tick): int
    {
        if ($tick < $this->epochMs) {
            throw new InvalidEpochException('The epoch cannot start after current time');
        }

        if ($tick > $this->lastTick) {
            throw new TimestampOverflowException($this->timestampBits);
        }

        return $tick - $this->epochMs;
    }
}
