<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Structure;

final class StdStructure implements StructureInterface
{
    public const int TIMESTAMP_BITS = 41;

    public const int DATACENTER_BITS = 5;

    public const int WORKERID_BITS = 5;

    public const int SEQUENCE_BITS = 12;

    public const string EPOCH_START_TIME = '2024-01-01 00:00:00';

    public function __construct(
        public int $timestampBits = self::TIMESTAMP_BITS,
        public int $datacenterBits = self::DATACENTER_BITS,
        public int $workerIdBits = self::WORKERID_BITS,
        public int $sequenceBits = self::SEQUENCE_BITS,
        public string $epochTime = self::EPOCH_START_TIME,
    ) {}
}
