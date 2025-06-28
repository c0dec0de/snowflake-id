<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Test\Sequence;

use C0dec0de\Snowflake\Sequence\PidBasedRandomSequenceGenerator;
use C0dec0de\Snowflake\Sequence\Store\StoreInterface;
use Mockery;
use phpmock\phpunit\PHPMock;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class PidBasedSequenceGeneratorGetPidFailureTest extends TestCase
{
    use PHPMock;

    protected function setUp(): void
    {
        $mock = $this->getFunctionMock('C0dec0de\Snowflake\Sequence', 'getmypid');
        $mock->expects(self::once())->willReturn(false);
    }

    public function testGetMyPidError(): void
    {
        $tick = 1;
        $sequenceBits = 12;

        $store = Mockery::mock(StoreInterface::class);
        $store->shouldReceive('set')->withAnyArgs();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cannot get current pid.');

        $generator = new PidBasedRandomSequenceGenerator($sequenceBits, $store);
        $generator->next($tick);
    }
}
