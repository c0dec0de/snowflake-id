# Changelog

## 0.2.0

### Added

- Support Redis Cluster through phpredis (`RedisCluster`) and Predis. CI runs integration tests for both clients against standalone Redis and Redis Cluster.

### Changed

- Require 64-bit PHP 8.4.28 or later in the 8.4 series, or PHP 8.5.13 or later. Use stable versions of the development dependencies.
- Reserve Redis sequences with a single atomic `EVAL` on one hash per `(datacenterId, workerId)` pair. Reservation hashes have no expiration.
- Track each node pair separately in `InMemoryStore`. Calls that use the defaults for both the store and node IDs reuse them within the same PHP execution.
- Include `LICENSE` in Git source archives.

### Fixed

- Pack the timestamp and sequence from the same reservation when a millisecond runs out of sequence numbers. Reject unresolved clock rollback and bound the wait for the clock to advance.
- Use the same fixed-epoch parser for generation and decoding. Decode timestamps in UTC with integer arithmetic.
- Reject negative node IDs, bit layouts that exceed 63 bits, and decoded IDs outside the configured layout or signed 64-bit range.

### Breaking changes and upgrade

The arguments and return types of `Snowflake::int()` and `Snowflake::string()` are unchanged. Continue to use the original layout and fixed epoch when decoding existing IDs.

- `SequenceGeneratorInterface::next(SequenceRequest $request, ClockInterface $clock): SequenceReservation` returns the Unix millisecond and sequence used for the ID. Validate each candidate with `$request->elapsedMilliseconds($tick)` before reserving it.
- `StoreInterface::tryReserve(int $datacenterId, int $workerId, int $tick, int $maxSequence): ?int` replaces `get()` and `set()`. Reserve each sequence atomically. Return `null` only when the sequence range for that millisecond is exhausted. Throw an exception on clock rollback or storage failure.
- Construct the standard generator with `new StdSequenceGenerator($store)` and the local store with `new InMemoryStore()`.
- Replace the removed experimental PID-based generator with the standard generator and a store appropriate for your deployment.
- Redis uses a new key format. Before reusing a node pair, stop the old issuers and ensure that the first new tick is strictly later than the last tick issued by the old version. You can also assign unused node pairs.

A duplicate ID after Redis failover is very unlikely. It requires both the loss of a confirmed reservation under asynchronous replication and reuse of the same tick and node pair. Protect reservation keys from eviction.

## 0.1.3 - 2025-07-31

- Remove the obsolete `README.MD` export exclusion from `.gitattributes`.

## 0.1.2 - 2025-06-29

- Tag the same source tree as 0.1.1.

## 0.1.1 - 2025-06-29

- Add `.gitattributes` rules to exclude development files, tests, and `LICENSE` from Git archives.
- Add release, build, coverage, and tooling badges to the README.

## 0.1.0 - 2025-06-29

- Initial release for 64-bit PHP 8.4 or later.
- Generate Snowflake IDs as integers or decimal strings, with configurable epochs and bit layouts. Decode IDs with `Helper`.
- Provide in-memory and Redis sequence stores, the standard sequence generator, and an experimental PID-based generator.
