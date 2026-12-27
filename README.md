# Bounded Varnish cache-tag demo

A small, independently reconstructed Drupal 10/11-compatible **architecture example**. It is not client source, not a production-ready purge integration, and does not claim measured production results. Created with AI assistance for a demonstration of the design. 

## Problem

A page can depend on thousands of entities. Serializing every cache tag into one HTTP header can exceed infrastructure limits. Truncating the list silently loses dependencies, leaving some cached pages stale. Flushing everything on every update is expensive.

## Decision

1. Encode distinct tags into a space-separated header if they fit within a configurable byte budget (4096 in this example).
2. If the tag set is too large or contains a tag outside the supported transport grammar, encode only a reserved overflow marker. Never truncate tags.
3. On each nonempty invalidation batch, issue exact bans for supported tags and one ban for the overflow marker. Unsupported tags can only occur in overflow responses, so the marker covers them.
4. Acknowledge the batch only if all operations succeed. Retry the whole batch when a transport operation fails; repeated bans must be idempotent.
5. The tradeoff: changes evict all overflow responses, even unrelated ones. Normal responses retain precise invalidation. The design prioritizes bounded header size and correctness without flushing the entire cache.

The reverse proxy needs matching token-boundary semantics and a dedicated trusted invalidation transport; it must not expose arbitrary BAN operations publicly. Budget is the header value size, not the total HTTP response header block. Deploy the encoder and invalidation behavior together, and clear old representations during an authorized migration. Neither live Varnish nor Drupal's response pipeline is wired by this repository.

## Files to show

* [TagHeaderEncoder](src/Cache/TagHeaderEncoder.php): bounded representation.
* [BatchInvalidator](src/Cache/BatchInvalidator.php): exact and overflow invalidation, retry contract.
* [Regression tests](tests/run.php): threshold, deduplication, unsupported tags, partial failure, retry, and simulated proxy correctness.

## Run locally

Requires PHP 8.1+; no Composer dependencies for the pure-PHP tests.

```sh
php tests/run.php
```

To explore as a Drupal module, place repository contents in `modules/custom/bounded_cache_tags` and enable it. Two services register the encoder and invalidation planner; an actual proxy adapter, response integration, dispatch queue, and operational limits must be implemented for a real deployment.

## Scope

This design preserves dependency invalidation for objects cached through this representation. It does not solve concurrent response-generation versus invalidation races, network partition reconciliation, global cache generation changes, or arbitrary reverse-proxy failure modes. The in-memory transport is a test double only.
