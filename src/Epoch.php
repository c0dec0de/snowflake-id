<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake;

use C0dec0de\Snowflake\Exception\InvalidEpochException;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Throwable;

/**
 * @internal
 */
final class Epoch
{
    /** @var null|array{value: string, milliseconds: int} */
    private static ?array $cachedEpoch = null;

    public static function milliseconds(string $epoch): int
    {
        if (self::$cachedEpoch !== null && $epoch === self::$cachedEpoch['value']) {
            return self::$cachedEpoch['milliseconds'];
        }

        try {
            $parts = \date_parse($epoch);
            $isUnixTimestamp = \preg_match('/\A@-?[0-9]+(?:\.[0-9]+)?\z/', $epoch) === 1;
            if (!$isUnixTimestamp && ($parts['year'] === false || $parts['month'] === false || $parts['day'] === false || isset($parts['relative']))) {
                throw new InvalidArgumentException('The epoch must be a fixed date.');
            }

            $epochSeconds = new DateTimeImmutable($epoch, new DateTimeZone('UTC'))->getTimestamp();
        } catch (Throwable $throwable) {
            throw new InvalidEpochException(\sprintf('Invalid epoch format: %s', $epoch), previous: $throwable);
        }

        if ($epochSeconds < \intdiv(PHP_INT_MIN, 1000) || $epochSeconds > \intdiv(PHP_INT_MAX, 1000)) {
            throw new InvalidEpochException('The epoch is outside the supported millisecond range.');
        }

        $milliseconds = $epochSeconds * 1000;
        self::$cachedEpoch = ['value' => $epoch, 'milliseconds' => $milliseconds];

        return $milliseconds;
    }
}
