<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence\Store;

use C0dec0de\Snowflake\Exception\ClockMovedBackwardsException;
use InvalidArgumentException;

interface StoreInterface
{
    /**
     * Atomically reserve a sequence between zero and the inclusive limit for the specified node.
     *
     * A null result means the tick is exhausted and leaves the state unchanged.
     *
     * @throws ClockMovedBackwardsException If the tick precedes the last reservation for the node
     * @throws InvalidArgumentException If a node ID or the sequence limit is negative
     */
    public function tryReserve(int $datacenterId, int $workerId, int $tick, int $maxSequence): ?int;
}
