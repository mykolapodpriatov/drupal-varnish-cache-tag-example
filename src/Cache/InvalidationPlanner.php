<?php

declare(strict_types=1);

namespace Drupal\bounded_cache_tags\Cache;

/** Plans token-based bans without a global flush. */
final class InvalidationPlanner {
  /** @param list<string> $tags
   *  @return list<string>
   */
  public function plan(array $tags): array {
    if ($tags === []) {
      return [];
    }
    $exact = [];
    foreach ($tags as $tag) {
      if (TagHeaderEncoder::isExactTag($tag)) {
        $exact[$tag] = $tag;
      }
    }
    return [...array_values($exact), TagHeaderEncoder::OVERFLOW];
  }
}
