<?php

/**
 * @file
 * The updating robot, demo version. A separate program: it talks to Drupal
 * only over HTTP, through JSON:API and the two achpr endpoints, with its own
 * account. It runs on the server after the site is up, and prints one line
 * per step and check.
 *
 *   1. Reads what it "found" (content/robot/incoming.json).
 *   2. Skips anything already in Drupal (same source id).
 *   3. Creates the English record as a draft sent for review, then adds the
 *      French version, also for review.
 *   4. Checks that visitors cannot see it and that the robot cannot publish.
 *   5. A stand-in approver publishes it (in real life: a person, in Drupal).
 *   6. Checks visitors now see it, in English and French, and on the news page.
 *   7. Checks that pages come from Drupal's cache for visitors.
 *
 * Environment: DRUPAL_URL (http://web), ROBOT_USER, ROBOT_PASS, APPROVER_USER,
 * APPROVER_PASS. Usage: php tools/robot/robot.php [path/to/incoming.json]
 */

$base = rtrim(getenv('DRUPAL_URL') ?: 'http://web', '/');
$robot = [getenv('ROBOT_USER') ?: 'robot-demo', getenv('ROBOT_PASS') ?: ''];
$approver = [getenv('APPROVER_USER') ?: 'approver-demo', getenv('APPROVER_PASS') ?: ''];
$file = $argv[1] ?? __DIR__ . '/../../content/robot/incoming.json';
$bad = 0;

function http(string $method, string $url, ?array $auth = NULL, $body = NULL, string $type = 'application/vnd.api+json'): array {
  $ch = curl_init($url);
  $headers = ['Accept: ' . $type];
  if ($body !== NULL) {
    $headers[] = 'Content-Type: ' . $type;
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
  }
  if ($auth) {
    curl_setopt($ch, CURLOPT_USERPWD, $auth[0] . ':' . $auth[1]);
  }
  curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => TRUE, CURLOPT_HEADER => TRUE, CURLOPT_TIMEOUT => 60]);
  $raw = curl_exec($ch);
  $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
  $hsize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
  curl_close($ch);
  $head = substr((string) $raw, 0, $hsize);
  $text = substr((string) $raw, $hsize);
  return ['code' => $code, 'head' => $head, 'text' => $text, 'json' => json_decode($text, TRUE)];
}
function check(string $label, bool $ok, string $detail = ''): void {
  global $bad;
  printf("%-60s %-4s %s\n", $label, $ok ? 'ok' : 'FAIL', $detail);
  if (!$ok) {
    $bad++;
  }
}
function html(array $paragraphs): string {
  $out = '';
  foreach ($paragraphs as $i => $p) {
    $out .= '<p id="p' . ($i + 1) . '">' . htmlspecialchars($p, ENT_QUOTES) . '</p>';
  }
  return $out;
}
function term_id(string $base, string $vocab, string $name, array $auth): ?string {
  $r = http('GET', "$base/jsonapi/taxonomy_term/$vocab?filter[name]=" . rawurlencode($name), $auth);
  return $r['json']['data'][0]['id'] ?? NULL;
}

if (!$robot[1] || !$approver[1]) {
  print "ROBOT_PASS or APPROVER_PASS missing; robot not run.\n";
  exit(1);
}
// Wait for the site to answer (it starts just before the robot).
for ($i = 0; $i < 60 && http('GET', "$base/user/login", NULL, NULL, 'text/html')['code'] !== 200; $i++) {
  sleep(2);
}
$incoming = json_decode(file_get_contents($file), TRUE)['documents'] ?? [];
printf("robot: %d document(s) found to process\n", count($incoming));

foreach ($incoming as $doc) {
  // 2. Already there?
  $r = http('GET', "$base/jsonapi/node/document?filter[field_source_id]=" . rawurlencode($doc['source_id']) . '&fields[node--document]=title,drupal_internal__nid', $robot);
  check('robot can read through JSON:API', $r['code'] === 200, "HTTP {$r['code']}");
  $existing = $r['json']['data'][0] ?? NULL;
  if ($existing) {
    $nid = $existing['attributes']['drupal_internal__nid'];
    print "already in Drupal as node $nid: not created again\n";
  }
  else {
    // 3. Create the draft, sent for review.
    $type = term_id($base, 'doc_type', $doc['type'], $robot);
    $rel = ['field_doc_type' => ['data' => $type ? ['type' => 'taxonomy_term--doc_type', 'id' => $type] : NULL]];
    $themes = array_values(array_filter(array_map(fn($n) => ($id = term_id($base, 'theme', $n, $robot)) ? ['type' => 'taxonomy_term--theme', 'id' => $id] : NULL, $doc['themes'] ?? [])));
    if ($themes) {
      $rel['field_themes'] = ['data' => $themes];
    }
    $t = microtime(TRUE);
    $r = http('POST', "$base/jsonapi/node/document", $robot, ['data' => [
      'type' => 'node--document',
      'attributes' => [
        'title' => $doc['en']['title'],
        'langcode' => 'en',
        'field_source_id' => $doc['source_id'],
        'field_date' => $doc['date'],
        'field_date_precision' => 'day',
        'field_body' => ['value' => html($doc['en']['paragraphs']), 'format' => 'document_html'],
        'field_achpr_url' => ['uri' => $doc['achpr_url']],
        'field_translation_kind' => 'original',
        'moderation_state' => 'needs_review',
        'revision_log' => 'Created by the updating robot from SharePoint (demo)',
      ],
      'relationships' => $rel,
    ]]);
    $nid = $r['json']['data']['attributes']['drupal_internal__nid'] ?? NULL;
    check('robot creates the English draft through JSON:API', $r['code'] === 201 && $nid, "HTTP {$r['code']}, node $nid, " . round((microtime(TRUE) - $t) * 1000) . ' ms' . ($r['code'] !== 201 ? ' ' . substr($r['text'], 0, 300) : ''));
    check('draft is waiting for review', ($r['json']['data']['attributes']['moderation_state'] ?? '') === 'needs_review', $r['json']['data']['attributes']['moderation_state'] ?? '?');
    check('draft has its type', (bool) $type, $doc['type']);
    if (!$nid) {
      continue;
    }
    // French version, through the achpr endpoint.
    $r = http('POST', "$base/achpr/api/translate/$nid/fr?_format=json", $robot, [
      'title' => $doc['fr']['title'], 'body' => html($doc['fr']['paragraphs']), 'kind' => 'machine', 'note' => $doc['fr']['note'], 'state' => 'needs_review',
    ], 'application/json');
    check('robot adds the French version, also for review', $r['code'] === 201, "HTTP {$r['code']} " . ($r['code'] !== 201 ? substr($r['text'], 0, 200) : ''));
  }

  // 4. Hidden from visitors; the robot cannot publish.
  $state0 = http('GET', "$base/node/$nid");
  if ($existing && $state0['code'] === 200) {
    print "(already published on an earlier run; review checks skipped)\n";
  }
  else {
    check('visitors cannot see the draft', in_array($state0['code'], [403, 404], TRUE), "HTTP {$state0['code']}");
    $r = http('POST', "$base/achpr/api/moderate/$nid?_format=json", $robot, ['state' => 'published'], 'application/json');
    check('the robot is refused when it tries to publish', $r['code'] === 403, "HTTP {$r['code']}");
    // 5. The approver publishes.
    $r = http('POST', "$base/achpr/api/moderate/$nid?_format=json", $approver, ['state' => 'published'], 'application/json');
    check('the approver publishes it (both languages)', $r['code'] === 200, "HTTP {$r['code']} " . implode(',', $r['json']['languages'] ?? []));
  }

  // 6. Visible now.
  $en = http('GET', "$base/node/$nid", NULL, NULL, 'text/html');
  check('visitors see it in English', $en['code'] === 200 && str_contains($en['text'], 'Elimination of Violence'), "HTTP {$en['code']}");
  $fr = http('GET', "$base/fr/node/$nid", NULL, NULL, 'text/html');
  check('visitors see it in French, labelled as machine translation', $fr['code'] === 200 && str_contains($fr['text'], 'violence à l') && str_contains($fr['text'], 'achpr-langnote'), "HTTP {$fr['code']}");
  $news = http('GET', "$base/news", NULL, NULL, 'text/html');
  check('it appears on the news page at once', str_contains($news['text'], 'Elimination of Violence Against Women'), 'news page ' . $news['code']);
}

// 7. Caching for visitors.
http('GET', "$base/library", NULL, NULL, 'text/html');
$t = microtime(TRUE);
$r = http('GET', "$base/library", NULL, NULL, 'text/html');
$ms = round((microtime(TRUE) - $t) * 1000);
check('second visit to a page is served from cache', (bool) preg_match('/x-drupal-cache:\s*HIT/i', $r['head']), "X-Drupal-Cache HIT, $ms ms");
$r = http('GET', "$base/library", $robot, NULL, 'text/html');
check('signed-in users bypass the visitor cache', !preg_match('/x-drupal-cache:\s*HIT/i', $r['head']), 'no visitor cache for accounts');

// 8. Warm the visitor cache, so the first visitor after an update gets cached pages.
$warm = ['/', '/library', '/decisions', '/recommendations', '/news', '/analysis', '/accessibility'];
$n = 0;
foreach (['', '/fr', '/pt-pt', '/ar'] as $prefix) {
  foreach ($warm as $path) {
    $r = http('GET', $base . $prefix . ($path === '/' && $prefix ? '' : $path), NULL, NULL, 'text/html');
    $n += $r['code'] === 200 ? 1 : 0;
  }
}
check('main pages in four languages warmed in the visitor cache', $n === 4 * count($warm), "$n of " . 4 * count($warm));

print $bad ? "$bad robot checks failed.\n" : "All robot checks passed.\n";
exit($bad ? 1 : 0);
