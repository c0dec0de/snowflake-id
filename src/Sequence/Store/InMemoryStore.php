<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence\Store;

use C0dec0de\Snowflake\ClockInterface;

final class InMemoryStore implements StoreInterface
{
    private const int TWO_SECONDS_IN_MS = 2000;

    private int $callCounter = 0;

    /** @var array<int, int> */
    private array $sequences = [];

    public function __construct(private ClockInterface $clock) {}

    public function get(int $tick): int
    {
        $this->clearOutdatedSequences();

        return $this->sequences[$tick] ?? 0;
    }

    public function set(int $tick, ?int $value = null): void
    {
        $currentSequence = $this->sequences[$tick] ?? null;

        if ($currentSequence === null && $value !== null) {
            $this->sequences[$tick] = $value;
        }

        if ($currentSequence !== null && $value !== null) {
            $this->sequences[$tick] = $value;
        }

        if ($currentSequence === null && $value === null) {
            $this->sequences[$tick] = 0;
        }

        if ($currentSequence !== null && $value === null) {
            $this->sequences[$tick] = ++$currentSequence;
        }

        $this->clearOutdatedSequences();
    }

    private function clearOutdatedSequences(): void
    {
        ++$this->callCounter;
        if ($this->callCounter < 20) {
            return;
        }

        $currentMs = $this->clock->msTimestamp();
        foreach (\array_keys($this->sequences) as $msTimestamp) {
            if (($currentMs - $msTimestamp) >= self::TWO_SECONDS_IN_MS) {
                unset($this->sequences[$msTimestamp]);
            }
        }

        $this->callCounter = 0;
    }
}
