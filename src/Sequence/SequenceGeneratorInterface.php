<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence;

interface SequenceGeneratorInterface
{
    public function next(int $tick): int;
}
