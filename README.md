# ❄️ c0dec0de/snowflake-id

Generate and decode Snowflake IDs in PHP. A Snowflake ID is a time-sortable 64-bit integer made up of a timestamp, a node identifier, and a sequence number. The sequence lets a node generate multiple IDs in the same millisecond.

[![GitHub release](https://img.shields.io/github/v/release/c0dec0de/snowflake-id)](https://github.com/c0dec0de/snowflake-id/releases)
![PHP](https://img.shields.io/badge/PHP-64--bit-blue)
[![Build](https://github.com/c0dec0de/snowflake-id/actions/workflows/ci.yml/badge.svg)](https://github.com/c0dec0de/snowflake-id/actions)
![Tested With PHPUnit](https://img.shields.io/badge/Tested_with-PHPUnit-blue)
[![Coverage Status](https://coveralls.io/repos/github/c0dec0de/snowflake-id/badge.svg?branch=0.x)](https://coveralls.io/github/c0dec0de/snowflake-id?branch=0.x)
![PHPStan](https://img.shields.io/badge/PHPStan-Level%209-brightgreen?logo=php)
![Psalm Level 1](https://img.shields.io/badge/Psalm-Level%201-blueviolet?logo=php)
![License](https://img.shields.io/github/license/c0dec0de/snowflake-id)

## Installation

Requires a 64-bit build of PHP, version 8.4.28 or later in the 8.4 series, or version 8.5.13 or later.

```bash
composer require c0dec0de/snowflake-id
```

## Quick start

Generate an ID with `Snowflake::int()`, or use `Snowflake::string()` when you need a decimal string. Each call generates a new ID.

```php
<?php

declare(strict_types=1);

use C0dec0de\Snowflake\Helper;
use C0dec0de\Snowflake\Snowflake;

require __DIR__ . '/vendor/autoload.php';

$id = Snowflake::int();
$idAsString = Snowflake::string();
$parts = Helper::disassembleSnowflakeId($id);

var_dump($id, $idAsString, $parts['datetime']);
```

Calls without arguments reuse an in-memory store and automatically chosen node IDs within the current PHP execution.

## Choosing a sequence store

| Where you generate IDs | What to use |
| --- | --- |
| One PHP execution, such as a CLI script | Use the default in-memory store. |
| Long-lived workers, such as RoadRunner | Reuse one `InMemoryStore` per worker across requests. Assign a distinct `(datacenterId, workerId)` pair to each live worker. |
| PHP-FPM or processes sharing a node pair | Use a shared `RedisStore`. Each PHP-FPM request starts with fresh in-memory state. |

If a replacement worker reuses a node pair with an empty in-memory store, its first timestamp must be later than the last one issued for that pair.

Use the same epoch and bit layout across all generators whose IDs will be used together. When generators share a node pair through Redis, point them at the same Redis deployment and database, with the same client-side key prefix if configured.

## Redis setup

`RedisStore` accepts a configured phpredis client (`Redis` or `RedisCluster`) or a `Predis\Client` in standalone or cluster mode. Enable the `redis` extension to use phpredis, or run `composer require predis/predis` to use Predis.

This example uses phpredis with a local Redis server.

```php
<?php

declare(strict_types=1);

use C0dec0de\Snowflake\Sequence\Store\RedisStore;
use C0dec0de\Snowflake\Snowflake;

require __DIR__ . '/vendor/autoload.php';

$client = new Redis();
$client->connect('127.0.0.1', 6379, 2.5);
$store = new RedisStore($client);

$id = Snowflake::int(
    store: $store,
    datacenterId: 1,
    workerId: 1,
);
```

Each reservation attempt uses one atomic `EVAL` on a single key for the node pair.

- For Redis Cluster, use a cluster-aware client and database 0.
- If Redis uses ACLs, allow `EVAL`, `HMGET`, `HSET`, `HINCRBY`, `HGET`, and `EXISTS` on the reservation keys, plus any cluster discovery commands your client needs.
- Keep reservation keys without expiration and protect them from eviction.

A duplicate ID after Redis failover is very unlikely. It can happen if asynchronous replication leaves the promoted replica without a confirmed reservation and a later request reuses the same timestamp and node pair.

## ID format and customization

`41 bits timestamp | 5 bits datacenter ID | 5 bits worker ID | 12 bits sequence`

The timestamp counts milliseconds since `2024-01-01 00:00:00 UTC`. The default layout allows 4,096 IDs per millisecond for each node pair.

To change field widths or the epoch, pass a configured `StdStructure` to the generator or implement `StructureInterface`. Use a fixed epoch and pass the same layout and epoch to `Helper::disassembleSnowflakeId()` when decoding.

Both Snowflake and UUIDv7 sort by time. A Snowflake ID fits in a signed 64-bit integer (`BIGINT`). Snowflake generators need distinct node ID pairs or shared sequence state. UUIDv7 uses 128 bits and can be generated independently on each node. [UUIDv7 specification](https://www.rfc-editor.org/rfc/rfc9562.html#section-5.7)

## Upgrading

Version 0.2.0 changes the Redis key format and the contracts for custom stores and generators. Read the [upgrade guide](CHANGELOG.md#breaking-changes-and-upgrade) before updating an existing deployment.

[Release history](CHANGELOG.md)

## License

[MIT](LICENSE)

## Credits

Inspired by Twitter's Snowflake algorithm.
