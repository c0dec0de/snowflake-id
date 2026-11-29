<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence;

use C0dec0de\Snowflake\ClockInterface;
use C0dec0de\Snowflake\Exception\ClockMovedBackwardsException;
use C0dec0de\Snowflake\Exception\SequenceWaitTimeoutException;
use C0dec0de\Snowflake\Sequence\Store\StoreInterface;
use RuntimeException;

final readonly class StdSequenceGenerator implements SequenceGeneratorInterface
{
    private const int WAIT_TIMEOUT_NS = 100_000_000;

    public function __construct(private StoreInterface $store) {}

    public function next(SequenceRequest $request, ClockInterface $clock): SequenceReservation
    {
        $tick = $clock->msTimestamp();
        $waitStartedAt = null;
        $retriedStaleTick = false;

        while (true) {
            $request->elapsedMilliseconds($tick);

            try {
                $sequence = $this->store->tryReserve($request->datacenterId, $request->workerId, $tick, $request->maxSequence);
            } catch (ClockMovedBackwardsException $exception) {
                if ($retriedStaleTick) {
                    throw $exception;
                }

                $retriedStaleTick = true;
                $freshTick = $clock->msTimestamp();
                if ($freshTick <= $tick) {
                    throw $exception;
                }

                $tick = $freshTick;

                continue;
            }

            if ($sequence !== null) {
                return new SequenceReservation($tick, $sequence);
            }

            $waitStartedAt ??= $this->monotonicTime();
            $tick = $this->waitForNextTick($clock, $tick, $waitStartedAt);
        }
    }

    private function waitForNextTick(ClockInterface $clock, int $tick, int $waitStartedAt): int
    {
        do {
            if ($this->monotonicTime() - $waitStartedAt >= self::WAIT_TIMEOUT_NS) {
                throw new SequenceWaitTimeoutException();
            }

            \usleep(1);
            $nextTick = $clock->msTimestamp();

            if ($nextTick < $tick) {
                throw new ClockMovedBackwardsException($tick, $nextTick);
            }
        } while ($nextTick === $tick);

        return $nextTick;
    }

    private function monotonicTime(): int
    {
        $time = hrtime(true);
        if (!\is_int($time)) {
            throw new RuntimeException('Cannot read the monotonic clock.');
        }

        return $time;
    }
}
