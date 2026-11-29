<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake;

use C0dec0de\Snowflake\Exception\InvalidEpochException;
use C0dec0de\Snowflake\Exception\InvalidSnowflakeIdException;
use C0dec0de\Snowflake\Structure\StdStructure;
use C0dec0de\Snowflake\Structure\StructureInterface;
use InvalidArgumentException;

final class Helper
{
    /**
     * @return array{
     *     timestamp: int,
     *     datetime: string,
     *     datacenter_id: int,
     *     worker_id: int,
     *     sequence: int,
     *     total_bits: int
     * }
     *
     * @throws InvalidArgumentException|InvalidEpochException|InvalidSnowflakeIdException
     */
    public static function disassembleSnowflakeId(
        int|string $snowflakeId,
        StructureInterface $structure = new StdStructure(),
    ): array {
        if (\is_string($snowflakeId)) {
            if ($snowflakeId === '' || \preg_match('/\A0*+([1-9][0-9]{0,18})?\z/', $snowflakeId, $parts) !== 1) {
                throw new InvalidSnowflakeIdException();
            }

            $decimal = $parts[1] ?? '0';
            $snowflakeId = (int) $decimal;
            // A 19-digit decimal can still overflow and be clamped to PHP_INT_MAX.
            if ((string) $snowflakeId !== $decimal) {
                throw new InvalidSnowflakeIdException();
            }
        }

        $sequenceBits = $structure->sequenceBits;
        $workerIdBits = $structure->workerIdBits;
        $datacenterBits = $structure->datacenterBits;
        $timestampBits = $structure->timestampBits;
        $widths = [$timestampBits, $datacenterBits, $workerIdBits, $sequenceBits];
        $totalBits = \array_sum($widths);
        if (\min($widths) < 0 || $totalBits > 63) {
            throw new InvalidArgumentException('Snowflake field widths must be non-negative and use at most 63 bits in total.');
        }

        if ($snowflakeId < 0 || ($snowflakeId >> $totalBits) !== 0) {
            throw new InvalidSnowflakeIdException();
        }

        $sequenceMask = -1 ^ (-1 << $sequenceBits);
        $workerIdMask = -1 ^ (-1 << $workerIdBits);
        $datacenterMask = -1 ^ (-1 << $datacenterBits);
        $timestampMask = -1 ^ (-1 << $timestampBits);

        $sequence = $snowflakeId & $sequenceMask;
        $workerId = ($snowflakeId >> $sequenceBits) & $workerIdMask;
        $datacenterId = ($snowflakeId >> ($sequenceBits + $workerIdBits)) & $datacenterMask;
        $timestamp = ($snowflakeId >> ($sequenceBits + $workerIdBits + $datacenterBits)) & $timestampMask;

        $epoch = $structure->epochTime;

        try {
            $epochMs = Epoch::milliseconds($epoch);
        } catch (InvalidEpochException $invalidEpochException) {
            throw new InvalidEpochException(
                \sprintf('Cannot create DateTimeImmutable from epoch "%s"', $epoch),
                previous: $invalidEpochException,
            );
        }

        if ($epochMs > PHP_INT_MAX - $timestamp) {
            throw new InvalidSnowflakeIdException();
        }

        $tickMs = $epochMs + $timestamp;
        $seconds = \intdiv($tickMs, 1000);
        $milliseconds = $tickMs % 1000;
        if ($milliseconds < 0) {
            --$seconds;
            $milliseconds += 1000;
        }

        return [
            'timestamp' => $timestamp,
            'datetime' => \sprintf('%s.%06d', \gmdate('Y-m-d H:i:s', $seconds), $milliseconds * 1000),
            'datacenter_id' => $datacenterId,
            'worker_id' => $workerId,
            'sequence' => $sequence,
            'total_bits' => $totalBits,
        ];
    }
}
