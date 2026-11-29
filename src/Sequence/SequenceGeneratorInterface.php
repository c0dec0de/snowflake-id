<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence;

use C0dec0de\Snowflake\ClockInterface;

interface SequenceGeneratorInterface
{
    /** Return the actual Unix millisecond and its reserved sequence for the requested node. */
    public function next(SequenceRequest $request, ClockInterface $clock): SequenceReservation;
}
