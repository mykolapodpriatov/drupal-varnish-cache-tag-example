<?php

declare(strict_types=1);

namespace Drupal\bounded_cache_tags\Cache;

/** Encodes tags without losing dependency information on overflow. */
final class TagHeaderEncoder {
  public const OVERFLOW = 'demo-cache:overflow';

  public function __construct(private readonly int $budget) {
    if ($budget < strlen(self::OVERFLOW)) {
      throw new \InvalidArgumentException('Budget must fit the overflow marker.');
    }
  }

  public static function isExactTag(string $tag): bool {
    return $tag !== self::OVERFLOW && preg_match('/\A[A-Za-z0-9_.:-]+\z/', $tag) === 1;
  }

  /** @param list<string> $tags */
  public function encode(array $tags): string {
    $unique = [];
    $size = 0;
    foreach ($tags as $tag) {
      if (!self::isExactTag($tag)) {
        return self::OVERFLOW;
      }
      if (isset($unique[$tag])) {
        continue;
      }
      $size += strlen($tag) + ($unique === [] ? 0 : 1);
      if ($size > $this->budget) {
        return self::OVERFLOW;
      }
      $unique[$tag] = true;
    }
    return implode(' ', array_keys($unique));
  }
}
