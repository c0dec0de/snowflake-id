<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence;

use C0dec0de\Snowflake\Sequence\Store\StoreInterface;

abstract class AbstractSequenceGenerator
{
    public function __construct(protected readonly StoreInterface $store, protected int $length) {}
}
