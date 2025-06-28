<?php

declare(strict_types=1);

namespace C0dec0de\Snowflake\Benchmark;

use C0dec0de\Snowflake\Clock;
use C0dec0de\Snowflake\Sequence\PidBasedRandomSequenceGenerator;
use C0dec0de\Snowflake\Sequence\Store\InMemoryStore;
use C0dec0de\Snowflake\Snowflake;
use C0dec0de\Snowflake\Structure\StdStructure;
use C0dec0de\Snowflake\Structure\StructureInterface;
use PhpBench\Attributes\Iterations;
use PhpBench\Attributes\OutputTimeUnit;
use PhpBench\Attributes\RetryThreshold;
use PhpBench\Attributes\Revs;
use PhpBench\Attributes\Sleep;
use PhpBench\Attributes\Warmup;

class SnowflakeBench
{
    private PidBasedRandomSequenceGenerator $pidBasedGenerator;

    private StructureInterface $structure;

    public function __construct()
    {
        $this->pidBasedGenerator = new PidBasedRandomSequenceGenerator(
            sequenceBits: 1,
            store: new InMemoryStore(new Clock()),
        );

        $this->structure = new StdStructure(epochTime: '1970-01-01 00:00:00');
    }

    #[Iterations(5)]
    #[OutputTimeUnit('milliseconds')]
    #[RetryThreshold(1.1)]
    #[Revs(10000)]
    #[Sleep(1000)]
    #[Warmup(2)]
    public function benchGenerationWithInMemoryStoreAndStdGenerator(): void
    {
        $id = Snowflake::int();
    }

    #[Iterations(5)]
    #[OutputTimeUnit('milliseconds')]
    #[RetryThreshold(1.1)]
    #[Revs(10000)]
    #[Sleep(1000)]
    #[Warmup(2)]
    public function benchInMemoryStoreStdGeneratorString(): void
    {
        $id = Snowflake::string();
    }

    #[Iterations(5)]
    #[OutputTimeUnit('milliseconds')]
    #[RetryThreshold(1.1)]
    #[Revs(10000)]
    #[Sleep(1000)]
    #[Warmup(2)]
    public function benchInMemoryStoreStdGeneratorStringWithCustomEpoch(): void
    {
        $id = Snowflake::string(structure: $this->structure);
    }

    #[Iterations(5)]
    #[OutputTimeUnit('milliseconds')]
    #[RetryThreshold(1.1)]
    #[Revs(10000)]
    #[Sleep(1000)]
    #[Warmup(2)]
    public function benchInMemoryStorePidBasedGeneratorString(): void
    {
        $id = Snowflake::string(
            generator: $this->pidBasedGenerator,
        );
    }
}
