<?php

/**
 * @file
 * Indexes everything into Meilisearch and runs the F5 and F6 tests, with
 * timings. Prints one line per test and "All search checks passed." at the end.
 *
 * Run: vendor/bin/drush php:script ../tools/drupal/check_search.php
 */

use Drupal\achpr_site\Controller\SearchController as S;
use Drupal\search_api\Entity\Index;

$index = Index::load('achpr_content');
if (!$index || !S::client()) {
  print "Search not configured.\n";
  exit(1);
}

// Index every item now, and wait until Meilisearch has taken them in.
$index->clear();
$index->reindex();
$t = microtime(TRUE);
$n = $index->indexItems(-1);
$tracked = $index->getTrackerInstance()->getTotalItemsCount();
printf("indexed %d of %d items in %.1f s\n", $n, $tracked, microtime(TRUE) - $t);
$stats = S::client()->index(S::INDEX)->stats();
printf("Meilisearch holds %d documents\n", $stats['numberOfDocuments'] ?? -1);

$bad = 0;
$check = function (string $label, bool $ok, string $detail) use (&$bad) {
  printf("%-58s %-4s %s\n", $label, $ok ? 'ok' : 'FAIL', $detail);
  if (!$ok) {
    $bad++;
  }
};

$documents = (int) \Drupal::entityQuery('node')->accessCheck(FALSE)->condition('type', ['document', 'decision'], 'IN')->condition('status', 1)->condition('default_langcode', 1)->count()->execute();
$r = S::run('', [], 'en', 0, 1);
$check('English: every record once (originals or English)', $r['total'] === $documents, "{$r['total']} of $documents");
$r = S::run('', [], 'fr', 0, 1);
$check('French: every record once (French version or original)', $r['total'] === $documents, "{$r['total']} of $documents");

$r = S::run('torture', [], 'en');
$check('"torture" finds documents', $r['total'] > 0, "{$r['total']} results, {$r['engine_ms']} ms in Meilisearch, {$r['total_ms']} ms total");
$r2 = S::run('tortur', [], 'en');
$check('"tortur" (unfinished word) finds them too', $r2['total'] > 0, "{$r2['total']} results, {$r2['total_ms']} ms");
$r3 = S::run('torure', [], 'en');
$check('"torure" (typo) finds them too', $r3['total'] > 0, "{$r3['total']} results");

$r = S::run('droits de l\'homme', [], 'fr');
$fr = count(array_filter($r['hits'], fn($h) => ($h['search_api_language'] ?? '') === 'fr'));
$check('French query on the French site finds French text', $fr > 0, "{$r['total']} results, $fr of the first page in French, {$r['total_ms']} ms");

$r = S::run('', [], 'en', 0, 1);
foreach (S::FACETS as $f) {
  $check("facet counts returned: $f", !empty($r['facets'][$f]), count($r['facets'][$f] ?? []) . ' values');
}
$type = array_key_first($r['facets']['type'] ?? []);
$expect = $r['facets']['type'][$type] ?? -1;
$rt = S::run('', ['type' => $type], 'en', 0, 1);
$check("filter by type \"$type\" matches its count", $rt['total'] === $expect, "{$rt['total']} = $expect");
$country = array_key_first($r['facets']['countries'] ?? []);
$rc = S::run('', ['type' => $type, 'countries' => $country], 'en', 0, 1);
$check("type + country \"$country\": counts update", $rc['total'] <= $rt['total'], "{$rc['total']} of {$rt['total']}");
$year = max(array_keys($r['facets']['year'] ?? [0 => 0]));
$ry = S::run('', ['year' => (string) $year], 'en', 0, 1);
$check("filter by year $year", $ry['total'] === ($r['facets']['year'][$year] ?? -1), "{$ry['total']}");

$times = [];
foreach (['commission', 'rights of women', 'Kenya', 'freedom of expression', 'détention'] as $q) {
  $times[] = S::run($q, [], 'en')['total_ms'];
}
sort($times);
$check('five queries answered under 100 ms each', max($times) < 100, 'slowest ' . max($times) . ' ms, fastest ' . min($times) . ' ms');

print $bad ? "$bad search checks failed.\n" : "All search checks passed.\n";
if ($bad) {
  exit(1);
}
