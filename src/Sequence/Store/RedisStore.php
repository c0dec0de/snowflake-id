<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Sequence\Store;

use C0dec0de\Snowflake\Exception\ClockMovedBackwardsException;
use C0dec0de\Snowflake\Sequence\Store\Redis\PredisAdapter;
use C0dec0de\Snowflake\Sequence\Store\Redis\RedisAdapter;
use C0dec0de\Snowflake\Sequence\Store\Redis\RedisConnectionAdapterInterface;
use InvalidArgumentException;
use Predis\Client as PredisClient;
use Redis;
use RedisCluster;
use RuntimeException;
use Throwable;
use UnexpectedValueException;

final readonly class RedisStore implements StoreInterface
{
    private const string RESERVE = <<<'LUA'
        -- Lua numbers cannot represent every 64-bit integer exactly.
        local function unsignedLess(left, right)
            if #left ~= #right then
                return #left < #right
            end
            return left < right
        end

        local function signedLess(left, right)
            local leftNegative = left:sub(1, 1) == '-'
            local rightNegative = right:sub(1, 1) == '-'
            if leftNegative ~= rightNegative then
                return leftNegative
            end
            if leftNegative then
                return unsignedLess(right:sub(2), left:sub(2))
            end
            return unsignedLess(left, right)
        end

        local function isUnsigned(value, limit)
            return value and (value == '0' or value:match('^[1-9][0-9]*$')) and not unsignedLess(limit, value)
        end

        local function isTick(value)
            if value and value:sub(1, 1) == '-' then
                local magnitude = value:sub(2)
                return magnitude ~= '0' and isUnsigned(magnitude, '9223372036854775808')
            end
            return isUnsigned(value, '9223372036854775807')
        end

        local key, tick, limit = KEYS[1], ARGV[1], ARGV[2]
        local state = redis.call('HMGET', key, 'tick', 'sequence')
        local lastTick, lastSequence = state[1], state[2]

        if lastTick or lastSequence then
            if not isTick(lastTick) or not isUnsigned(lastSequence, '9223372036854775807') then
                return redis.error_reply('ERR Invalid Snowflake reservation state')
            end

            if signedLess(tick, lastTick) then
                return {'rollback', lastTick}
            end

            if tick == lastTick then
                if not unsignedLess(lastSequence, limit) then
                    return {'exhausted'}
                end

                -- HINCRBY increments exactly. HGET returns the value as a string.
                redis.call('HINCRBY', key, 'sequence', 1)
                return {'reserved', redis.call('HGET', key, 'sequence')}
            end
        elseif redis.call('EXISTS', key) == 1 then
            return redis.error_reply('ERR Invalid Snowflake reservation state')
        end

        redis.call('HSET', key, 'tick', tick, 'sequence', '0')
        return {'reserved', '0'}
        LUA;

    private RedisConnectionAdapterInterface $redisAdapter;

    public function __construct(PredisClient|Redis|RedisCluster $client)
    {
        $this->redisAdapter = $client instanceof PredisClient
            ? new PredisAdapter($client)
            : new RedisAdapter($client);
    }

    public function tryReserve(int $datacenterId, int $workerId, int $tick, int $maxSequence): ?int
    {
        if ($datacenterId < 0 || $workerId < 0 || $maxSequence < 0) {
            throw new InvalidArgumentException('Node IDs and the maximum sequence must be non-negative.');
        }

        $key = \sprintf('snowflake:sequence:v2:%d:%d', $datacenterId, $workerId);

        try {
            $response = $this->redisAdapter->eval(self::RESERVE, $key, [(string) $tick, (string) $maxSequence]);
        } catch (Throwable $throwable) {
            throw new RuntimeException('Redis did not confirm the Snowflake reservation.', previous: $throwable);
        }

        if ($response === ['exhausted']) {
            return null;
        }

        if (!\is_array($response) || !\array_is_list($response) || \count($response) !== 2) {
            throw new UnexpectedValueException('Invalid Snowflake reservation response from Redis.');
        }

        [$status, $value] = $response;
        if (!\is_string($value) || (string) (int) $value !== $value) {
            throw new UnexpectedValueException('Redis returned an invalid integer for the Snowflake reservation.');
        }

        $number = (int) $value;
        if ($status === 'rollback' && $number > $tick) {
            throw new ClockMovedBackwardsException($number, $tick);
        }

        if ($status !== 'reserved' || $number < 0 || $number > $maxSequence) {
            throw new UnexpectedValueException('Invalid Snowflake reservation response from Redis.');
        }

        return $number;
    }
}
