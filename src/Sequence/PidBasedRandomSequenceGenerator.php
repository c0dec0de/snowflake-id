<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence;

use C0dec0de\Snowflake\Sequence\Store\StoreInterface;
use RuntimeException;

final class PidBasedRandomSequenceGenerator extends AbstractSequenceGenerator implements SequenceGeneratorInterface
{
    public function __construct(int $sequenceBits, StoreInterface $store)
    {
        $sequenceLength = -1 ^ (-1 << $sequenceBits);

        parent::__construct(
            store: $store,
            length: $sequenceLength,
        );
    }

    public function next(int $tick): int
    {
        $base = \random_int(0, PHP_INT_MAX);
        $pid = getmypid();
        if ($pid === false) {
            throw new RuntimeException('Cannot get current pid.');
        }

        $sequence = ($base ^ $pid) & $this->length;
        $this->store->set(
            tick: $tick,
            value: $sequence,
        );

        return $sequence;
    }
}
