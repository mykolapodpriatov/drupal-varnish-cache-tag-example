# Bounded Cache Tags for Drupal and Varnish

A standalone Drupal 10/11-compatible reference implementation for bounded cache-tag headers and reliable reverse-proxy invalidation. The original example was developed with AI assistance, contains no client source code, and does not claim measured production results.

## Background

Drupal pages can depend on thousands of entities. Serializing every cache tag into an HTTP response header may exceed infrastructure limits. Truncating the list silently discards dependencies, allowing affected pages to remain stale. Flushing the entire cache on every change is expensive.

## Architecture

1. Encode distinct tags into a space-separated header if they fit within a configurable byte budget (4096 bytes by default).
2. If the tag set is too large or contains a tag outside the supported transport grammar, encode only a reserved overflow marker rather than truncating the list.
3. For each nonempty invalidation batch, issue exact bans for supported tags and one ban for the overflow marker. Unsupported tags can occur only in overflow representations, so the marker covers them.
4. Acknowledge the batch only if all operations succeed. Retry the original batch when a transport operation fails; repeated bans must be idempotent.

The trade-off is that content changes invalidate all overflow responses, even unrelated ones. Normal responses retain precise invalidation. The approach bounds header size without losing dependencies or flushing the entire cache.

## Installation

The standalone PHP components require PHP 8.1 or later and have no Composer dependencies.

To register the services in Drupal 10 or 11, place the repository contents in `modules/custom/bounded_cache_tags` and enable the module. The module registers the tag encoder and invalidation planner; it does not automatically alter HTTP responses or send requests to a reverse proxy.

## Tests

Run the deterministic regression checks:

```sh
php tests/run.php
```

The checks cover the byte threshold, deduplication, unsupported tags, partial failures, retries, and simulated proxy invalidation. GitHub Actions runs the checks across multiple PHP versions.

## Integration and limitations

A production integration requires a response adapter, a trusted invalidation transport, a dispatch queue, proxy-side token-boundary matching, and appropriate operational limits. The byte budget applies to the header value rather than the entire HTTP response header block. Deploy the encoder and invalidation behavior together; handle previously cached representations during an authorized migration.

The design preserves dependency invalidation for objects cached through this representation. It does not solve concurrent response-generation versus invalidation races, network partition reconciliation, global cache generation changes, or arbitrary reverse-proxy failure modes. The in-memory transport is a test double; the repository is not a production-ready purge integration and has not been tested against a live Drupal/Varnish installation.
