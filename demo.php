<?php
declare(strict_types=1);

use Drupal\bounded_cache_tags\Cache\{InvalidationPlanner, TagHeaderEncoder};

spl_autoload_register(static function (string $class): void {
  $prefix = 'Drupal\\bounded_cache_tags\\';
  if (str_starts_with($class, $prefix)) {
    require __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
  }
});

$encoder = new TagHeaderEncoder(32);
$planner = new InvalidationPlanner();
echo "Normal header:   " . $encoder->encode(['node:1', 'node:2']) . PHP_EOL;
echo "Overflow header: " . $encoder->encode(['node:1', ...array_map(static fn(int $i): string => 'node:' . $i, range(2, 20))]) . PHP_EOL;
echo "Invalidate node:1 (planned token-specific bans only):" . PHP_EOL;
foreach ($planner->plan(['node:1']) as $tag) {
  echo "  BAN " . $tag . PHP_EOL;
}
