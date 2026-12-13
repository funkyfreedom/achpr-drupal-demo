<?php

/**
 * @file
 * Builds the list pages (library, news, decisions, recommendations), the menu
 * and the editorial workflow. Idempotent: run again to rebuild.
 *
 * Run: vendor/bin/drush php:script ../tools/drupal/build_views.php
 */

use Drupal\views\Entity\View;
use Drupal\workflows\Entity\Workflow;
use Drupal\user\Entity\Role;
use Drupal\menu_link_content\Entity\MenuLinkContent;

$lang_render = '***LANGUAGE_language_content***';

/** One column of a table. */
function f_field($table, $field, $label, array $extra = []) {
  return $extra + [
    'id' => $field, 'table' => $table, 'field' => $field, 'label' => $label,
    'plugin_id' => 'field', 'entity_type' => 'node',
    'entity_field' => preg_replace('/_target_id$|_value$/', '', $field),
    'exclude' => FALSE, 'element_label_colon' => FALSE,
  ];
}

function f_title() {
  return f_field('node_field_data', 'title', t('Title'), [
    'type' => 'string', 'settings' => ['link_to_entity' => TRUE],
  ]);
}

function f_ref($name, $label, $link = FALSE) {
  return f_field("node__$name", $name, $label, [
    'type' => 'entity_reference_label', 'settings' => ['link' => $link],
    'group_column' => 'target_id', 'group_columns' => [], 'delta_limit' => 0,
    'multi_type' => 'separator', 'separator' => ', ',
  ]);
}

function f_date($label) {
  return f_field('node__field_date', 'field_date', $label, [
    'type' => 'datetime_custom', 'settings' => ['date_format' => 'Y-m-d', 'timezone_override' => ''],
  ]);
}

/** A select filter on a taxonomy reference that the visitor can change. */
function x_term($name, $vid, $label) {
  return [
    'id' => "{$name}_target_id", 'table' => "node__$name", 'field' => "{$name}_target_id",
    'plugin_id' => 'taxonomy_index_tid', 'operator' => 'or', 'value' => [],
    'vid' => $vid, 'type' => 'select', 'hierarchy' => FALSE, 'limit' => TRUE,
    'exposed' => TRUE, 'expose' => [
      'operator_id' => "{$name}_op", 'label' => $label, 'identifier' => str_replace('field_', '', $name),
      'multiple' => FALSE, 'remember' => FALSE, 'required' => FALSE, 'reduce' => FALSE,
    ],
  ];
}

function x_text($table, $field, $label, $id = 'q') {
  return [
    'id' => $field, 'table' => $table, 'field' => $field, 'plugin_id' => 'string',
    'operator' => 'contains', 'value' => '', 'exposed' => TRUE,
    'expose' => ['operator_id' => "{$field}_op", 'label' => $label, 'identifier' => $id, 'remember' => FALSE, 'required' => FALSE],
  ];
}

/** Builds and saves one view with a page display at $path. */
function make_view($id, $label, $bundle, $path, array $fields, array $filters, $sort_date = TRUE, $header = '') {
  global $lang_render;
  if ($old = View::load($id)) {
    $old->delete();
  }
  $base_filters = [
    'status' => ['id' => 'status', 'table' => 'node_field_data', 'field' => 'status', 'plugin_id' => 'boolean', 'value' => '1', 'entity_type' => 'node', 'entity_field' => 'status'],
    'type' => ['id' => 'type', 'table' => 'node_field_data', 'field' => 'type', 'plugin_id' => 'bundle', 'value' => [$bundle => $bundle], 'entity_type' => 'node', 'entity_field' => 'type'],
    // One row per record, shown in the visitor's language when a translation exists.
    'default_langcode' => ['id' => 'default_langcode', 'table' => 'node_field_data', 'field' => 'default_langcode', 'plugin_id' => 'boolean', 'value' => '1', 'entity_type' => 'node', 'entity_field' => 'default_langcode'],
  ];
  $sorts = $sort_date
    ? ['field_date_value' => ['id' => 'field_date_value', 'table' => 'node__field_date', 'field' => 'field_date_value', 'plugin_id' => 'datetime', 'order' => 'DESC', 'granularity' => 'day']]
    : ['nid' => ['id' => 'nid', 'table' => 'node_field_data', 'field' => 'nid', 'plugin_id' => 'standard', 'order' => 'ASC']];
  $columns = [];
  foreach ($fields as $k => $f) {
    $columns[$k] = $k;
  }
  $default = [
    'id' => 'default', 'display_plugin' => 'default', 'display_title' => 'Default', 'position' => 0,
    'display_options' => [
      'title' => $label,
      'access' => ['type' => 'perm', 'options' => ['perm' => 'access content']],
      'cache' => ['type' => 'tag', 'options' => []],
      'query' => ['type' => 'views_query', 'options' => ['distinct' => TRUE]],
      'exposed_form' => ['type' => 'basic', 'options' => ['submit_button' => t('Apply'), 'reset_button' => TRUE, 'reset_button_label' => t('Reset')]],
      'pager' => ['type' => 'full', 'options' => ['items_per_page' => 25, 'offset' => 0]],
      'style' => ['type' => 'table', 'options' => ['columns' => $columns, 'default' => '', 'sticky' => FALSE, 'summary' => '', 'empty_table' => TRUE, 'caption' => $label]],
      'row' => ['type' => 'fields', 'options' => []],
      'fields' => $fields,
      'filters' => $base_filters + $filters,
      'sorts' => $sorts,
      'rendering_language' => $lang_render,
      'header' => $header ? ['area_text_custom' => ['id' => 'area_text_custom', 'table' => 'views', 'field' => 'area_text_custom', 'plugin_id' => 'text_custom', 'empty' => TRUE, 'content' => $header]] : [],
      'empty' => ['area_text_custom' => ['id' => 'area_text_custom', 'table' => 'views', 'field' => 'area_text_custom', 'plugin_id' => 'text_custom', 'empty' => TRUE, 'content' => (string) t('Nothing matches these filters.')]],
      'use_ajax' => FALSE,
    ],
    'cache_metadata' => ['max-age' => -1, 'contexts' => ['languages:language_content', 'languages:language_interface', 'url', 'url.query_args', 'user.permissions'], 'tags' => []],
  ];
  $page = [
    'id' => 'page_1', 'display_plugin' => 'page', 'display_title' => 'Page', 'position' => 1,
    'display_options' => ['path' => $path, 'display_extenders' => []],
  ];
  $view = View::create([
    'id' => $id, 'label' => $label, 'module' => 'views', 'base_table' => 'node_field_data', 'base_field' => 'nid',
    'display' => ['default' => $default, 'page_1' => $page], 'status' => TRUE, 'langcode' => 'en',
  ]);
  $view->save();
  print "view $id at /$path\n";
}

make_view('achpr_library', 'Library', 'document', 'library', [
  'title' => f_title(),
  'field_doc_type' => f_ref('field_doc_type', t('Type')),
  'field_date' => f_date(t('Date')),
  'field_countries' => f_ref('field_countries', t('Countries')),
], [
  'title' => x_text('node_field_data', 'title', t('Title contains'), 'title'),
  'field_doc_type_target_id' => x_term('field_doc_type', 'doc_type', t('Type')),
  'field_countries_target_id' => x_term('field_countries', 'country', t('Country')),
  'field_themes_target_id' => x_term('field_themes', 'theme', t('Theme')),
], TRUE, '<p>' . t('A sample of documents from the African Commission, in the languages available. Search with filters comes in a later step.') . '</p>');

// News: press releases, communiqués, statements and media advisories.
$news_types = [];
foreach (['Press Releases', 'Final Communiqués', 'Communiqués', 'Statements', 'Media Advisories', 'Announcements'] as $name) {
  foreach (\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => 'doc_type', 'name' => $name]) as $t) {
    $news_types[$t->id()] = $t->id();
  }
}
make_view('achpr_news', 'News', 'document', 'news', [
  'field_date' => f_date(t('Date')),
  'title' => f_title(),
  'field_doc_type' => f_ref('field_doc_type', t('Type')),
], [
  'news_types' => [
    'id' => 'news_types', 'table' => 'node__field_doc_type', 'field' => 'field_doc_type_target_id',
    'plugin_id' => 'taxonomy_index_tid', 'operator' => 'or', 'value' => $news_types, 'vid' => 'doc_type', 'type' => 'select', 'limit' => TRUE,
  ],
]);

make_view('achpr_decisions', 'Decisions on communications', 'decision', 'decisions', [
  'title' => f_title(),
  'field_comm_numbers' => f_field('node__field_comm_numbers', 'field_comm_numbers_value', t('Communication'), ['field' => 'field_comm_numbers', 'id' => 'field_comm_numbers', 'type' => 'string', 'group_column' => 'value', 'delta_limit' => 0, 'multi_type' => 'separator', 'separator' => ', ']),
  'field_date' => f_date(t('Date')),
  'field_countries' => f_ref('field_countries', t('Respondent state')),
  'field_outcome' => f_field('node__field_outcome', 'field_outcome', t('Outcome'), ['type' => 'string', 'group_column' => 'value', 'delta_limit' => 0, 'multi_type' => 'separator', 'separator' => ', ']),
], [
  'field_countries_target_id' => x_term('field_countries', 'country', t('Respondent state')),
], TRUE, '<p>' . t('Each decision shows its numbered paragraphs, the decisions it cites, and the articles of the Charter it applies. A citation opens the cited paragraph in place.') . '</p>');

make_view('achpr_recommendations', 'Recommendations', 'recommendation', 'recommendations', [
  'field_body' => f_field('node__field_body', 'field_body', t('Recommendation'), ['type' => 'basic_string']),
  'field_document' => f_ref('field_document', t('Source'), TRUE),
  'field_addressees' => f_ref('field_addressees', t('Addressed to')),
  'field_countries' => f_ref('field_countries', t('Country')),
  'field_year' => f_field('node__field_year', 'field_year', t('Year'), ['type' => 'number_integer', 'settings' => ['thousand_separator' => '', 'prefix_suffix' => FALSE]]),
], [
  'field_body_value' => x_text('node__field_body', 'field_body_value', t('Text contains'), 'text'),
  'field_addressees_target_id' => x_term('field_addressees', 'addressee', t('Addressed to')),
  'field_countries_target_id' => x_term('field_countries', 'country', t('Country')),
  'field_themes_target_id' => x_term('field_themes', 'theme', t('Theme')),
], FALSE, '<p>' . t('Every recommendation the Commission made in the sample documents, with who it is addressed to. Each links back to its source document.') . '</p>');

// Main menu, with titles in the four languages.
$menu = [
  ['/library', 'Library', 'Bibliothèque', 'Biblioteca', 'المكتبة'],
  ['/decisions', 'Decisions', 'Décisions', 'Decisões', 'القرارات'],
  ['/recommendations', 'Recommendations', 'Recommandations', 'Recomendações', 'التوصيات'],
  ['/news', 'News', 'Actualités', 'Notícias', 'الأخبار'],
  ['/analysis', 'Analysis', 'Analyse', 'Análise', 'التحليل'],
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

// Front page.
\Drupal::configFactory()->getEditable('system.site')->set('page.front', '/home')->set('name', 'African Commission documents (demo)')->save();

// Editorial workflow: the robot drafts, an editor checks, an approver publishes.
$wf = Workflow::load('editorial');
if (!$wf) {
  $wf = Workflow::create(['id' => 'editorial', 'label' => 'Editorial', 'type' => 'content_moderation']);
  $type = $wf->getTypePlugin();
  $type->addState('draft', 'Draft');
  $type->addState('needs_review', 'Needs review');
  $type->addState('published', 'Published');
  $type->addState('archived', 'Archived');
}
$type = $wf->getTypePlugin();
$config = $type->getConfiguration();
$config['states']['draft'] = ['label' => 'Draft', 'published' => FALSE, 'default_revision' => FALSE, 'weight' => 0];
$config['states']['needs_review'] = ['label' => 'Needs review', 'published' => FALSE, 'default_revision' => FALSE, 'weight' => 1];
$config['states']['published'] = ['label' => 'Published', 'published' => TRUE, 'default_revision' => TRUE, 'weight' => 2];
$config['states']['archived'] = ['label' => 'Archived', 'published' => FALSE, 'default_revision' => TRUE, 'weight' => 3];
$config['transitions'] = [
  'create_new_draft' => ['label' => 'Save as draft', 'from' => ['draft', 'needs_review', 'published', 'archived'], 'to' => 'draft', 'weight' => 0],
  'submit_for_review' => ['label' => 'Send for review', 'from' => ['draft', 'needs_review'], 'to' => 'needs_review', 'weight' => 1],
  'publish' => ['label' => 'Publish', 'from' => ['draft', 'needs_review', 'published'], 'to' => 'published', 'weight' => 2],
  'archive' => ['label' => 'Archive', 'from' => ['published'], 'to' => 'archived', 'weight' => 3],
];
$config['entity_types']['node'] = ['document', 'decision', 'recommendation', 'instrument'];
$config['default_moderation_state'] = 'draft';
$type->setConfiguration($config);
$wf->save();
print "workflow editorial on document, decision, recommendation, instrument\n";

$common = ['access content', 'access content overview', 'view own unpublished content', 'view latest version', 'access toolbar', 'use editorial transition create_new_draft', 'use editorial transition submit_for_review', 'translate any entity'];
$roles = [
  'robot' => ['Robot (automatic updates)', ['create document content', 'edit any document content', 'create recommendation content', 'edit any recommendation content', 'use editorial transition create_new_draft', 'use editorial transition submit_for_review', 'access content', 'view latest version', 'view own unpublished content']],
  'editor' => ['Editor (documentalist)', array_merge($common, ['create document content', 'edit any document content', 'create decision content', 'edit any decision content', 'create recommendation content', 'edit any recommendation content', 'view any unpublished content', 'view all revisions', 'create content translations', 'update content translations'])],
  'approver' => ['Approver', array_merge($common, ['edit any document content', 'edit any decision content', 'edit any recommendation content', 'edit any instrument content', 'view any unpublished content', 'view all revisions', 'use editorial transition publish', 'use editorial transition archive', 'create content translations', 'update content translations'])],
];
$known = array_keys(\Drupal::service('user.permissions')->getPermissions());
foreach ($roles as $rid => [$label, $perms]) {
  $role = Role::load($rid) ?: Role::create(['id' => $rid, 'label' => $label]);
  $role->set('label', $label);
  foreach (array_unique($perms) as $p) {
    if (in_array($p, $known, TRUE)) {
      $role->grantPermission($p);
    }
    else {
      print "  (permission not found: $p)\n";
    }
  }
  $role->save();
  print "role $rid: " . count($role->getPermissions()) . " permissions\n";
}
