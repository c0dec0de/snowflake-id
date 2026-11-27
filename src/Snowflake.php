<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake;

use C0dec0de\Snowflake\Exception\DatacenterIdOverflowException;
use C0dec0de\Snowflake\Exception\InvalidEpochException;
use C0dec0de\Snowflake\Exception\MissingNodeConfigurationException;
use C0dec0de\Snowflake\Exception\TimestampOverflowException;
use C0dec0de\Snowflake\Exception\WorkerIdOverflowException;
use C0dec0de\Snowflake\Sequence\SequenceGeneratorInterface;
use C0dec0de\Snowflake\Sequence\StdSequenceGenerator;
use C0dec0de\Snowflake\Sequence\Store\InMemoryStore;
use C0dec0de\Snowflake\Sequence\Store\StoreInterface;
use C0dec0de\Snowflake\Structure\StdStructure;
use C0dec0de\Snowflake\Structure\StructureInterface;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final readonly class Snowflake
{
    private function __construct(
        private StructureInterface $structure,
        private SequenceGeneratorInterface $generator,
        private ClockInterface $clock,
        private ?int $datacenterId = null,
        private ?int $workerId = null,
    ) {}

    public static function int(
        ?StructureInterface $structure = null,
        ?StoreInterface $store = null,
        ?SequenceGeneratorInterface $generator = null,
        ?ClockInterface $clock = null,
        ?int $datacenterId = null,
        ?int $workerId = null,
    ): int {
        if (!$structure instanceof StructureInterface) {
            $structure = new StdStructure();
        }

        if (!$clock instanceof ClockInterface) {
            $clock = new Clock();
        }

        if (!$generator instanceof SequenceGeneratorInterface) {
            $store = $store instanceof StoreInterface ? $store : new InMemoryStore($clock);
            $generator = new StdSequenceGenerator(
                sequenceBits: $structure->sequenceBits,
                store: $store,
                clock: $clock,
            );
        }

        $maxDatacenter = -1 ^ (-1 << $structure->datacenterBits);
        $maxWorkerId = -1 ^ (-1 << $structure->workerIdBits);

        if ($datacenterId !== null && ($datacenterId < 0 || $datacenterId > $maxDatacenter)) {
            throw new DatacenterIdOverflowException(
                maxDatacenterId: $maxDatacenter,
                actualDatacenterId: $datacenterId,
            );
        }

        if ($workerId !== null && ($workerId < 0 || $workerId > $maxWorkerId)) {
            throw new WorkerIdOverflowException(
                maxWorkerId: $maxWorkerId,
                actualWorkerId: $workerId,
            );
        }

        if ($datacenterId === null) {
            $datacenterId = \random_int(0, $maxDatacenter);
        }

        if ($workerId === null) {
            $workerId = \random_int(0, $maxWorkerId);
        }

        $snowflake = new self(
            structure: $structure,
            generator: $generator,
            clock: $clock,
            datacenterId: $datacenterId,
            workerId: $workerId,
        );

        return $snowflake->generate();
    }

    public static function string(
        ?StructureInterface $structure = null,
        ?StoreInterface $store = null,
        ?SequenceGeneratorInterface $generator = null,
        ?ClockInterface $clock = null,
        ?int $datacenterId = null,
        ?int $workerId = null,
    ): string {
        return (string) self::int(
            structure: $structure,
            store: $store,
            generator: $generator,
            clock: $clock,
            datacenterId: $datacenterId,
            workerId: $workerId,
        );
    }

    private function generate(): int
    {
        $currentTime = $this->clock->msTimestamp();

        try {
            $epochDateTime = new DateTimeImmutable($this->structure->epochTime, new DateTimeZone('UTC'));
        } catch (Throwable) {
            throw new InvalidEpochException(
                \sprintf(
                    'Invalid epoch format: %s',
                    $this->structure->epochTime,
                ),
            );
        }

        $customEpoch = $epochDateTime->getTimestamp() * 1000;

        $timeDiff = $currentTime - $customEpoch;

        if ($timeDiff < 0) {
            throw new InvalidEpochException('The epoch cannot start after current time');
        }

        $maxTimeDiff = -1 ^ (-1 << $this->structure->timestampBits);

        if ($timeDiff > $maxTimeDiff) {
            throw new TimestampOverflowException($this->structure->timestampBits);
        }

        $sequence = $this->generator->next($currentTime);

        $workerShift = $this->structure->sequenceBits;
        $datacenterShift = $workerShift + $this->structure->workerIdBits;
        $timestampShift = $datacenterShift + $this->structure->datacenterBits;

        if ($this->datacenterId === null || $this->workerId === null) {
            throw new MissingNodeConfigurationException();
        }

        return
            ($timeDiff << $timestampShift)
            | ($this->datacenterId << $datacenterShift)
            | ($this->workerId << $workerShift)
            | $sequence;
    }
}
