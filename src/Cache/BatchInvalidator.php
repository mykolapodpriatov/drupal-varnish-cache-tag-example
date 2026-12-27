<?php

declare(strict_types=1);

namespace Drupal\bounded_cache_tags\Cache;

/** Only acknowledges the complete batch when every planned BAN succeeds. */
final class BatchInvalidator {
  public function __construct(
    private readonly InvalidationPlanner $planner,
    private readonly BanTransport $transport,
  ) {}

  /** @param list<string> $tags
   * Return false to keep the original batch for retry.
   */
  public function invalidate(array $tags): bool {
    $accepted = true;
    foreach ($this->planner->plan($tags) as $tag) {
      // Do not short circuit: even if one BAN fails, attempt the remainder.
      try {
        $result = $this->transport->ban($tag);
      }
      catch (\RuntimeException) {
        $result = false;
      }
      $accepted = $result && $accepted;
    }
    return $accepted;
  }
}
