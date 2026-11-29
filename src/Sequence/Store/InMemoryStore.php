<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence\Store;

use C0dec0de\Snowflake\Exception\ClockMovedBackwardsException;
use InvalidArgumentException;

final class InMemoryStore implements StoreInterface
{
    /** @var array<string, array{tick: int, sequence: int}> */
    private array $states = [];

    public function tryReserve(int $datacenterId, int $workerId, int $tick, int $maxSequence): ?int
    {
        if ($datacenterId < 0 || $workerId < 0 || $maxSequence < 0) {
            throw new InvalidArgumentException('Node IDs and the maximum sequence must be non-negative.');
        }

        $key = $datacenterId . ':' . $workerId;
        $state = $this->states[$key] ?? null;
        $sequence = 0;

        if ($state !== null) {
            if ($tick < $state['tick']) {
                throw new ClockMovedBackwardsException($state['tick'], $tick);
            }

            if ($tick === $state['tick']) {
                if ($state['sequence'] >= $maxSequence) {
                    return null;
                }

                $sequence = $state['sequence'] + 1;
            }
        }

        $this->states[$key] = ['tick' => $tick, 'sequence' => $sequence];

        return $sequence;
    }
}
