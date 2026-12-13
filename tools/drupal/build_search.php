<?php

/**
 * @file
 * Creates the Meilisearch server and the "achpr_content" index as Drupal
 * configuration. Idempotent. The Meilisearch key never goes in configuration:
 * settings.docker.php overrides it from the environment.
 *
 * Run: vendor/bin/drush php:script ../tools/drupal/build_search.php
 */

use Drupal\search_api\Entity\Index;
use Drupal\search_api\Entity\Server;

\Drupal::service('module_installer')->install(['search_api', 'search_api_meilisearch']);

$server = Server::load('meili') ?: Server::create(['id' => 'meili']);
$server->set('name', 'Meilisearch');
$server->set('description', 'Meilisearch in the "search" container. The key comes from the environment.');
$server->set('backend', 'search_api_meilisearch');
$server->set('backend_config', [
  'meilisearch_host_address' => 'http://search',
  'meilisearch_host_port' => '7700',
  'meilisearch_master_key' => '',
]);
$server->set('status', TRUE);
$server->save();
print "server meili saved\n";

$p = fn($id, $label, $type, $boost = NULL) => array_filter([
  'label' => $label, 'property_path' => $id, 'type' => $type, 'boost' => $boost,
], fn($v) => $v !== NULL);

$fields = [
  'title' => ['label' => 'Title', 'datasource_id' => 'entity:node', 'property_path' => 'title', 'type' => 'text', 'boost' => 5.0],
  'text' => $p('achpr_text', 'Text', 'text', 1.0),
  'kind' => $p('achpr_kind', 'Kind', 'string'),
  'type' => $p('achpr_type', 'Type', 'string'),
  'countries' => $p('achpr_countries', 'Countries', 'string'),
  'themes' => $p('achpr_themes', 'Themes', 'string'),
  'sessions' => $p('achpr_sessions', 'Sessions', 'string'),
  'year' => $p('achpr_year', 'Year', 'integer'),
  'date' => $p('achpr_date', 'Date', 'string'),
  'nid' => $p('achpr_nid', 'Record id', 'integer'),
  'url' => $p('achpr_url', 'Path', 'string'),
  'translations' => $p('achpr_translations', 'Languages', 'string'),
  'is_default' => $p('achpr_is_default', 'Original language', 'boolean'),
  'machine' => $p('achpr_machine', 'Machine translation', 'boolean'),
];

$index = Index::load('achpr_content') ?: Index::create(['id' => 'achpr_content']);
$index->set('name', 'Documents and decisions');
$index->set('description', 'Every document and decision, in every language it exists in.');
$index->set('server', 'meili');
$index->set('datasource_settings', [
  'entity:node' => [
    'bundles' => ['default' => FALSE, 'selected' => ['document', 'decision']],
    'languages' => ['default' => TRUE, 'selected' => []],
  ],
]);
$index->set('tracker_settings', ['default' => ['indexing_order' => 'fifo']]);
$index->set('options', ['cron_limit' => 100, 'index_directly' => TRUE, 'track_changes_in_references' => TRUE]);
$index->set('field_settings', $fields);
$index->set('processor_settings', [
  'achpr_search_fields' => ['weights' => ['add_properties' => 0]],
  'entity_status' => ['weights' => ['preprocess_index' => -10]],
  'language_with_fallback' => [],
]);
$index->set('status', TRUE);
try {
  $index->save();
  print "index achpr_content saved with " . count($fields) . " fields\n";
}
catch (\Throwable $e) {
  // Outside the server Meilisearch is not reachable; the configuration is
  // still valid and is created on the server from the exported files.
  print "index saved as configuration; Meilisearch not reachable here: " . $e->getMessage() . "\n";
}
