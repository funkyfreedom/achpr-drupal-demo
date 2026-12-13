<?php

/**
 * @file
 * Main menu with titles in four languages. Menu links are content, not
 * configuration, so a fresh install runs this. Idempotent.
 *
 * Run: vendor/bin/drush php:script ../tools/drupal/build_menu.php
 */

use Drupal\menu_link_content\Entity\MenuLinkContent;

// Main menu, with titles in the four languages.
$menu = [
  ['/library', 'Library', 'Bibliothèque', 'Biblioteca', 'المكتبة'],
  ['/decisions', 'Decisions', 'Décisions', 'Decisões', 'القرارات'],
  ['/recommendations', 'Recommendations', 'Recommandations', 'Recomendações', 'التوصيات'],
  ['/news', 'News', 'Actualités', 'Notícias', 'الأخبار'],
  ['/analysis', 'Analysis', 'Analyse', 'Análise', 'التحليل'],
  ['/search', 'Search', 'Recherche', 'Pesquisa', 'بحث'],
];
foreach (\Drupal::entityTypeManager()->getStorage('menu_link_content')->loadByProperties(['menu_name' => 'main']) as $old) {
  $old->delete();
}
foreach ($menu as $w => [$path, $en, $fr, $pt, $ar]) {
  $link = MenuLinkContent::create(['title' => $en, 'link' => ['uri' => 'internal:' . $path], 'menu_name' => 'main', 'weight' => $w, 'langcode' => 'en']);
  $link->save();
  foreach (['fr' => $fr, 'pt-pt' => $pt, 'ar' => $ar] as $lc => $tr) {
    $link->addTranslation($lc, ['title' => $tr, 'link' => ['uri' => 'internal:' . $path]])->save();
  }
}
print "menu: " . count($menu) . " links in 4 languages\n";

