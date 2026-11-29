<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence;

final readonly class SequenceReservation
{
    public function __construct(public int $tick, public int $sequence) {}
}
