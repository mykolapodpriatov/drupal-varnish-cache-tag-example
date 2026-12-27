<?php

declare(strict_types=1);

namespace Drupal\bounded_cache_tags\Cache;

interface BanTransport {
  /** Return true only if a token-specific, idempotent BAN is accepted. */
  public function ban(string $tag): bool;
}
