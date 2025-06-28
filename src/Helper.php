<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake;

use C0dec0de\Snowflake\Exception\InvalidEpochException;
use C0dec0de\Snowflake\Exception\InvalidSnowflakeIdException;
use C0dec0de\Snowflake\Structure\StdStructure;
use C0dec0de\Snowflake\Structure\StructureInterface;
use DateMalformedStringException;
use DateTimeImmutable;
use DateTimeZone;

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
     * @throws DateMalformedStringException|InvalidSnowflakeIdException
     */
    public static function disassembleSnowflakeId(
        int|string $snowflakeId,
        StructureInterface $structure = new StdStructure(),
    ): array {
        if (\is_string($snowflakeId)) {
            if (!\ctype_digit($snowflakeId)) {
                throw new InvalidSnowflakeIdException();
            }

            $snowflakeId = (int) $snowflakeId;
        }

        $sequenceBits = $structure->sequenceBits;
        $workerIdBits = $structure->workerIdBits;
        $datacenterBits = $structure->datacenterBits;
        $timestampBits = $structure->timestampBits;

        $sequenceMask = (1 << $sequenceBits) - 1;
        $workerIdMask = (1 << $workerIdBits) - 1;
        $datacenterMask = (1 << $datacenterBits) - 1;
        $timestampMask = (1 << $timestampBits) - 1;

        $sequence = $snowflakeId & $sequenceMask;
        $workerId = ($snowflakeId >> $sequenceBits) & $workerIdMask;
        $datacenterId = ($snowflakeId >> ($sequenceBits + $workerIdBits)) & $datacenterMask;
        $timestamp = ($snowflakeId >> ($sequenceBits + $workerIdBits + $datacenterBits)) & $timestampMask;

        $epoch = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $structure->epochTime, new DateTimeZone('UTC'));

        if ($epoch === false) {
            throw new InvalidEpochException(
                \sprintf('Cannot create DateTimeImmutable from epoch "%s"', $structure->epochTime),
            );
        }

        $datetime = $epoch->modify(
            \sprintf('+%s milliseconds', $timestamp),
        );

        return [
            'timestamp' => $timestamp,
            'datetime' => $datetime->format('Y-m-d H:i:s.u'),
            'datacenter_id' => $datacenterId,
            'worker_id' => $workerId,
            'sequence' => $sequence,
            'total_bits' => $timestampBits + $datacenterBits + $workerIdBits + $sequenceBits,
        ];
    }
}
