<?php
/**
 * Checks the imported content against the sample files. Run with:
 *   vendor/bin/drush php:script ../tools/drupal/check_import.php
 * Exits with code 1 if any count is off.
 */

$dir = \Drupal\Core\Site\Settings::get('achpr_content_dir', DRUPAL_ROOT . '/../../content/drupal');
$J = fn($f) => json_decode(file_get_contents("$dir/$f"), TRUE);
// Documents the robot adds later (content/robot/) are not part of the sample.
$robotFile = dirname($dir) . '/robot/incoming.json';
$robotIds = is_file($robotFile) ? array_column(json_decode(file_get_contents($robotFile), TRUE)['documents'] ?? [], 'source_id') : [];
$q = function ($type) use ($robotIds) {
  $query = \Drupal::entityQuery('node')->accessCheck(FALSE)->condition('type', $type);
  if ($type === 'document' && $robotIds) {
    $query->condition('field_source_id', $robotIds, 'NOT IN');
  }
  return $query;
};
$bad = 0;
$check = function ($label, $got, $want) use (&$bad) {
  $ok = $got == $want;
  if (!$ok) $bad++;
  printf("%-46s %6s %6s  %s\n", $label, $got, $want, $ok ? 'ok' : 'WRONG');
};
printf("%-46s %6s %6s\n", 'check', 'site', 'files');
if ($robotIds) {
  $added = \Drupal::entityQuery('node')->accessCheck(FALSE)->condition('type', 'document')->condition('field_source_id', $robotIds, 'IN')->count()->execute();
  printf("(documents added by the robot, not counted below: %d)\n", $added);
}

foreach (['doc_type' => 'term_document_types', 'country' => 'term_countries', 'theme' => 'term_themes', 'topic' => 'term_topics',
  'session' => 'term_sessions', 'mechanism' => 'term_mechanisms', 'addressee' => 'term_addressees', 'standard' => 'term_standards'] as $vid => $f) {
  $check("terms: $vid", \Drupal::entityQuery('taxonomy_term')->accessCheck(FALSE)->condition('vid', $vid)->count()->execute(), count($J("$f.json")));
}
$docs = $J('documents.json');
$check('documents', $q('document')->count()->execute(), count($docs));
$check('documents first published in French', $q('document')->condition('langcode', 'fr')->condition('default_langcode', 1)->count()->execute(),
  count(array_filter($docs, fn($d) => $d['langcode'] === 'fr')));
$check('documents with a French version', $q('document')->condition('langcode', 'fr')->count()->execute(),
  count(array_filter($docs, fn($d) => $d['langcode'] === 'fr')) + count($J('document_translations.json')));
$check('documents with a type', $q('document')->exists('field_doc_type')->count()->execute(), count($docs));
$check('documents with countries', $q('document')->exists('field_countries')->count()->execute(), count(array_filter($docs, fn($d) => $d['countries'])));
$check('documents with themes', $q('document')->exists('field_themes')->count()->execute(), count(array_filter($docs, fn($d) => $d['themes'])));
$check('documents with sessions', $q('document')->exists('field_sessions')->count()->execute(), count(array_filter($docs, fn($d) => $d['sessions'])));
$check('documents with text', $q('document')->exists('field_body')->condition('default_langcode', 1)->count()->execute(), count(array_filter($docs, fn($d) => $d['body'])));
$check('instruments', $q('instrument')->count()->execute(), count($J('instruments.json')));
$check('decisions', $q('decision')->count()->execute(), count($J('decisions.json')));
$cites = $J('citations.json');
$check('citations', $q('citation')->count()->execute(), count($cites));
$check('citations pointing at a decision in the sample', $q('citation')->exists('field_to_decision')->count()->execute(), count(array_filter($cites, fn($c) => $c['to_decision'])));
$check('provision references', $q('provision_ref')->count()->execute(), count($J('provisions.json')));
$check('provision references with an instrument', $q('provision_ref')->exists('field_instrument')->count()->execute(), count($J('provisions.json')));
$recs = $J('recommendations.json');
$check('recommendations', $q('recommendation')->count()->execute(), count($recs));
$check('recommendations linked to their document', $q('recommendation')->exists('field_document')->count()->execute(), count($recs));
$check('recommendations with an addressee', $q('recommendation')->exists('field_addressees')->count()->execute(), count(array_filter($recs, fn($r) => $r['addressees'])));

// paragraph anchors survive the text format: a decision's text must still hold id="p1"
$nid = current($q('decision')->range(0, 1)->execute());
$body = \Drupal\node\Entity\Node::load($nid)->get('field_body')->value;
$check('decision text keeps paragraph anchors', (int) str_contains($body, 'id="p1"'), 1);

print $bad ? "\nFAILED: $bad checks\n" : "\nAll import checks passed.\n";
if ($bad) exit(1);
