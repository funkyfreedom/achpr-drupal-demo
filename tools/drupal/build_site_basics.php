<?php

/**
 * @file
 * Site basics: short site name in four languages (one line on phones), our
 * favicon, the footer block in place of "Powered by Drupal". Idempotent.
 *
 * Run: vendor/bin/drush php:script ../tools/drupal/build_site_basics.php
 */

use Drupal\block\Entity\Block;

$names = ['en' => 'ACHPR documents (demo)', 'fr' => 'Documents CADHP (démo)', 'pt-pt' => 'Documentos CADHP (demo)', 'ar' => 'وثائق اللجنة الأفريقية (تجريبي)'];
\Drupal::configFactory()->getEditable('system.site')->set('name', $names['en'])->save();
foreach (['fr', 'pt-pt', 'ar'] as $lc) {
  \Drupal::languageManager()->getLanguageConfigOverride($lc, 'system.site')->set('name', $names[$lc])->save();
}
print "site name set in 4 languages\n";

$mod = \Drupal::service('extension.list.module')->getPath('achpr_site');
\Drupal::configFactory()->getEditable('olivero.settings')
  ->set('favicon.use_default', FALSE)
  ->set('favicon.path', $mod . '/images/favicon.ico')
  ->set('favicon.mimetype', 'image/vnd.microsoft.icon')
  ->save();
print "favicon set\n";

if ($powered = Block::load('olivero_powered')) {
  $powered->disable()->save();
}
$footer = Block::load('olivero_achpr_footer') ?: Block::create([
  'id' => 'olivero_achpr_footer', 'theme' => 'olivero', 'plugin' => 'achpr_footer',
  'region' => 'footer_bottom', 'weight' => 0,
  'settings' => ['id' => 'achpr_footer', 'label' => 'About this site', 'label_display' => '0', 'provider' => 'achpr_site'],
  'visibility' => [],
]);
$footer->setRegion('footer_bottom');
$footer->enable()->save();
print "footer block placed\n";
