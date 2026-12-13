<?php

/**
 * @file
 * Drupal settings for the demo server. Copied to sites/default/settings.php by
 * deploy/setup.sh. Every secret comes from the environment, never from git.
 */

$env = fn(string $k, $d = NULL) => getenv($k) !== FALSE ? getenv($k) : $d;

if ($env('DB_DRIVER', 'mysql') === 'sqlite') {
  // Used only to test a fresh install outside the server.
  $databases['default']['default'] = [
    'driver' => 'sqlite', 'database' => $env('SQLITE_PATH'), 'prefix' => '',
    'namespace' => 'Drupal\\sqlite\\Driver\\Database\\sqlite', 'autoload' => 'core/modules/sqlite/src/Driver/Database/sqlite/',
  ];
}
else {
  $databases['default']['default'] = [
    'driver' => 'mysql', 'host' => $env('DB_HOST', 'db'), 'port' => $env('DB_PORT', '3306'),
    'database' => $env('DB_NAME', 'drupal'), 'username' => $env('DB_USER', 'drupal'), 'password' => $env('DB_PASSWORD', ''),
    'prefix' => '', 'collation' => 'utf8mb4_general_ci',
    'namespace' => 'Drupal\\mysql\\Driver\\Database\\mysql', 'autoload' => 'core/modules/mysql/src/Driver/Database/mysql/',
  ];
}

$settings['hash_salt'] = $env('DRUPAL_HASH_SALT', 'not-set');
$settings['config_sync_directory'] = '../config/sync';
$settings['file_private_path'] = $env('DRUPAL_PRIVATE_FILES', '../private-files');
$settings['update_free_access'] = FALSE;
$settings['file_scan_ignore_directories'] = ['node_modules', 'bower_components'];
$settings['entity_update_batch_size'] = 50;
$settings['entity_update_backup'] = TRUE;
$settings['migrate_node_migrate_type_classic'] = FALSE;

// Behind Caddy, which ends HTTPS and forwards to Apache.
if ($domain = $env('SITE_DOMAIN')) {
  $settings['trusted_host_patterns'] = ['^' . preg_quote($domain) . '$', '^localhost$', '^web$'];
  $settings['reverse_proxy'] = TRUE;
  $settings['reverse_proxy_addresses'] = [$_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'];
  $settings['reverse_proxy_trusted_headers'] = \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_FOR
    | \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_HOST
    | \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_PORT
    | \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_PROTO;
}

// Meilisearch (step 7) reads these.
$settings['achpr_meili_host'] = $env('MEILI_HOST', 'http://search:7700');
$settings['achpr_meili_key'] = $env('MEILI_MASTER_KEY', '');
// The Search API server reads the same host and key, never from configuration.
$config['search_api.server.meili']['backend_config']['meilisearch_host_address'] = preg_replace('#:\d+$#', '', $env('MEILI_HOST', 'http://search:7700'));
$config['search_api.server.meili']['backend_config']['meilisearch_host_port'] = (string) (parse_url($env('MEILI_HOST', 'http://search:7700'), PHP_URL_PORT) ?: 7700);
$config['search_api.server.meili']['backend_config']['meilisearch_master_key'] = $env('MEILI_MASTER_KEY', '');

// Errors stay out of pages on the server.
$config['system.logging']['error_level'] = $env('DRUPAL_ERRORS', 'hide');
