<?php

declare(strict_types=1);

if (PHP_INT_SIZE !== 8) {
    $message = <<<'EOT'

        /**********************************************
         * ERROR: 64-bit system required
         *
         * The package "c0dec0de/snowflake-id" depends
         * on 64-bit integer support for ID generation.
         *
         * Please use a 64-bit version of PHP.
         **********************************************/

        EOT;

    \fwrite(STDERR, $message . PHP_EOL);

    exit(1);
}
