<?php
declare(strict_types=1);

use Drupal\bounded_cache_tags\Cache\{BanTransport, BatchInvalidator, InvalidationPlanner, TagHeaderEncoder};

spl_autoload_register(static function (string $class): void {
  $prefix = 'Drupal\\bounded_cache_tags\\';
  if (str_starts_with($class, $prefix)) {
    require __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
  }
});

function same(mixed $expected, mixed $actual, string $label): void {
  if ($actual !== $expected) {
    throw new RuntimeException($label . ': ' . var_export($actual, true));
  }
  echo "PASS: $label\n";
}

final class MemoryProxy implements BanTransport {
  public array $objects = [];
  public array $calls = [];
  public array $fail = [];
  public function ban(string $tag): bool {
    $this->calls[] = $tag;
    if (($this->fail[$tag] ?? false) === true) {
      return false;
    }
    foreach ($this->objects as $key => $header) {
      if (in_array($tag, explode(' ', $header), true)) {
        unset($this->objects[$key]);
      }
    }
    return true;
  }
}

$encoder = new TagHeaderEncoder(32);
$planner = new InvalidationPlanner();
$marker = TagHeaderEncoder::OVERFLOW;
$tag = str_repeat('a', 30);
same($tag . ' b', $encoder->encode([$tag, 'b']), 'exact byte limit');
same($marker, $encoder->encode([$tag, 'bb']), 'one byte above limit');
same('node:1 node:2', $encoder->encode(['node:1', 'node:1', 'node:2']), 'deduplicate exact tags');
same($marker, $encoder->encode(['unsupported tag']), 'unsupported tags use marker');
same('', $encoder->encode([]), 'empty tags');
same([], $planner->plan([]), 'empty invalidation has no bans');
same(['node:1', 'node:2', $marker], $planner->plan(['node:1', 'node:2', 'node:1']), 'exact tags and one shared marker');
same([$marker], $planner->plan(['unsupported tag']), 'unsupported invalidation still covers overflow');

$proxy = new MemoryProxy();
$proxy->objects = [
  'changed' => $encoder->encode(['node:1']),
  'unrelated' => $encoder->encode(['node:10']),
  'overflow' => $encoder->encode(['node:1', str_repeat('b', 32)]),
];
$worker = new BatchInvalidator($planner, $proxy);
$proxy->fail[$marker] = true;
same(false, $worker->invalidate(['node:1']), 'failed overflow requires retry');
same(['unrelated', 'overflow'], array_keys($proxy->objects), 'exact BAN succeeds without global flush or substring match');
$proxy->fail = [];
same(true, $worker->invalidate(['node:1']), 'idempotent retry succeeds');
same(['unrelated'], array_keys($proxy->objects), 'overflow removed and unrelated page retained');

$proxy->objects['changed'] = $encoder->encode(['node:1']);
$proxy->objects['overflow'] = $marker;
$proxy->fail['node:1'] = true;
same(false, $worker->invalidate(['node:1']), 'failed exact BAN requires retry');
same(['unrelated', 'changed'], array_keys($proxy->objects), 'overflow attempted after exact failure');
$proxy->fail = [];
same(true, $worker->invalidate(['node:1']), 'exact failure recovery');
same(['unrelated'], array_keys($proxy->objects), 'retry removes remaining stale object');
echo "All regression checks passed.\n";
