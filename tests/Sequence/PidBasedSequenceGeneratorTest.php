<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test\Sequence;

use C0dec0de\Snowflake\Sequence\PidBasedRandomSequenceGenerator;
use C0dec0de\Snowflake\Sequence\Store\StoreInterface;
use Mockery;
use PHPUnit\Framework\TestCase;

class PidBasedSequenceGeneratorTest extends TestCase
{
    public function testNextIsRandom(): void
    {
        $tick = 1;
        $sequenceBits = 12;

        $store = Mockery::mock(StoreInterface::class);
        $store->shouldReceive('set')
            ->atLeast()->once()
            ->withAnyArgs()
        ;

        $generator = new PidBasedRandomSequenceGenerator($sequenceBits, $store);
        $sequences = [
            $generator->next($tick),
            $generator->next($tick),
            $generator->next($tick),
        ];
        $uniqueSequences = \array_unique($sequences);

        self::assertCount(
            \count($sequences),
            $uniqueSequences,
            'Generated sequences are duplicated',
        );
    }
}
