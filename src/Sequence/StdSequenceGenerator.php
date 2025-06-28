<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence;

use C0dec0de\Snowflake\ClockInterface;
use C0dec0de\Snowflake\Sequence\Store\StoreInterface;

final class StdSequenceGenerator extends AbstractSequenceGenerator implements SequenceGeneratorInterface
{
    public function __construct(int $sequenceBits, StoreInterface $store, private ClockInterface $clock)
    {
        $sequenceLength = -1 ^ (-1 << $sequenceBits);

        parent::__construct(
            store: $store,
            length: $sequenceLength,
        );
    }

    public function next(int $tick): int
    {
        $sequence = $this->store->get($tick);
        while ($sequence > $this->length) {
            \usleep(1);
            $tick = $this->clock->msTimestamp();
            $sequence = $this->store->get($tick);
        }

        $this->store->set(
            tick: $tick,
            value: ($sequence + 1),
        );

        return $sequence;
    }
}
