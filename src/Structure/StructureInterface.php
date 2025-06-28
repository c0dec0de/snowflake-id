<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Structure;

interface StructureInterface
{
    public int $timestampBits { get; }

    public int $datacenterBits { get; }

    public int $workerIdBits { get; }

    public int $sequenceBits { get; }

    public string $epochTime { get; }
}
