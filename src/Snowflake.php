<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake;

use C0dec0de\Snowflake\Exception\DatacenterIdOverflowException;
use C0dec0de\Snowflake\Exception\WorkerIdOverflowException;
use C0dec0de\Snowflake\Sequence\SequenceGeneratorInterface;
use C0dec0de\Snowflake\Sequence\SequenceRequest;
use C0dec0de\Snowflake\Sequence\StdSequenceGenerator;
use C0dec0de\Snowflake\Sequence\Store\InMemoryStore;
use C0dec0de\Snowflake\Sequence\Store\StoreInterface;
use C0dec0de\Snowflake\Structure\StdStructure;
use C0dec0de\Snowflake\Structure\StructureInterface;
use InvalidArgumentException;
use UnexpectedValueException;

final class Snowflake
{
    private static ?int $defaultDatacenterId = null;

    private static ?int $defaultWorkerId = null;

    private static ?InMemoryStore $defaultStore = null;

    /** @codeCoverageIgnore The empty private constructor prevents instantiation. */
    private function __construct() {}

    public static function int(
        ?StructureInterface $structure = null,
        ?StoreInterface $store = null,
        ?SequenceGeneratorInterface $generator = null,
        ?ClockInterface $clock = null,
        ?int $datacenterId = null,
        ?int $workerId = null,
    ): int {
        $structure ??= new StdStructure();
        $timestampBits = $structure->timestampBits;
        $datacenterBits = $structure->datacenterBits;
        $workerBits = $structure->workerIdBits;
        $sequenceBits = $structure->sequenceBits;
        $widths = [$timestampBits, $datacenterBits, $workerBits, $sequenceBits];
        if (\min($widths) < 0 || \array_sum($widths) > 63) {
            throw new InvalidArgumentException('Snowflake field widths must be non-negative and use at most 63 bits in total.');
        }

        $maxDatacenter = -1 ^ (-1 << $datacenterBits);
        $maxWorkerId = -1 ^ (-1 << $workerBits);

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

        $datacenterId ??= (self::$defaultDatacenterId ??= \random_int(0, PHP_INT_MAX)) & $maxDatacenter;
        $workerId ??= (self::$defaultWorkerId ??= \random_int(0, PHP_INT_MAX)) & $maxWorkerId;

        $request = new SequenceRequest(
            datacenterId: $datacenterId,
            workerId: $workerId,
            epochMs: Epoch::milliseconds($structure->epochTime),
            timestampBits: $timestampBits,
            maxSequence: -1 ^ (-1 << $sequenceBits),
        );

        $generator ??= new StdSequenceGenerator($store ?? (self::$defaultStore ??= new InMemoryStore()));

        $reservation = $generator->next($request, $clock ?? new Clock());
        $elapsed = $request->elapsedMilliseconds($reservation->tick);
        if ($reservation->sequence < 0 || $reservation->sequence > $request->maxSequence) {
            throw new UnexpectedValueException(\sprintf('The sequence must be between 0 and %d.', $request->maxSequence));
        }

        $datacenterShift = $sequenceBits + $workerBits;
        $timestampShift = $datacenterShift + $datacenterBits;

        return
            ($elapsed << $timestampShift)
            | ($datacenterId << $datacenterShift)
            | ($workerId << $sequenceBits)
            | $reservation->sequence;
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
}
