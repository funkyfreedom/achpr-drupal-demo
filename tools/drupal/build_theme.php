<?php

/**
 * @file
 * Switches the public theme to achpr_theme (green and gold) and places its
 * blocks. Idempotent.
 *
 * Run: vendor/bin/drush php:script ../tools/drupal/build_theme.php
 */

use Drupal\block\Entity\Block;

\Drupal::service('theme_installer')->install(['achpr_theme']);
\Drupal::configFactory()->getEditable('system.theme')->set('default', 'achpr_theme')->save();

// Start from a clean slate for this theme.
foreach (\Drupal::entityTypeManager()->getStorage('block')->loadByProperties(['theme' => 'achpr_theme']) as $b) {
  $b->delete();
}
$place = function (string $id, string $plugin, string $region, int $weight, array $settings = [], array $visibility = []) {
  Block::create([
    'id' => "achpr_theme_$id", 'theme' => 'achpr_theme', 'plugin' => $plugin, 'region' => $region, 'weight' => $weight,
    'settings' => $settings + ['id' => $plugin, 'label' => $id, 'label_display' => '0'],
    'visibility' => $visibility,
  ])->save();
};
$place('main_menu', 'system_menu_block:main', 'primary_menu', 0, ['provider' => 'system', 'level' => 1, 'depth' => 1, 'expand_all_items' => FALSE, 'label' => 'Main navigation']);
$place('language', 'language_block:language_interface', 'language', 0, ['provider' => 'language']);
$place('breadcrumbs', 'system_breadcrumb_block', 'breadcrumb', 0, ['provider' => 'system']);
$place('messages', 'system_messages_block', 'highlighted', 0, ['provider' => 'system']);
$place('help', 'help_block', 'help', 0, ['provider' => 'help']);
$place('page_title', 'page_title_block', 'content', -10, ['provider' => 'core']);
$place('local_tasks', 'local_tasks_block', 'content', -9, ['provider' => 'core', 'primary' => TRUE, 'secondary' => TRUE]);
$place('local_actions', 'local_actions_block', 'content', -8, ['provider' => 'core']);
$place('content', 'system_main_block', 'content', 0, ['provider' => 'system']);
$place('footer', 'achpr_footer', 'footer', 0, ['provider' => 'achpr_site']);
// Home is the logo; Search is the button in the header.
\Drupal::service('plugin.manager.menu.link')->updateDefinition('standard.front_page', ['enabled' => FALSE]);
print "achpr_theme is the public theme, 10 blocks placed\n";
