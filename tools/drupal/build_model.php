<?php
/**
 * Builds the demo's content model once. Run with:
 *   vendor/bin/drush php:script ../tools/drupal/build_model.php
 * Then `drush config:export` writes it to config/sync, which is the lasting record.
 * Safe to run twice: anything that exists is left as it is.
 */

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\NodeType;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\language\Entity\ContentLanguageSettings;

$out = function ($m) { print $m . "\n"; };

// ------------------------------------------------------------------ helpers
function storage($entity, $name, $type, $settings = [], $cardinality = 1) {
  if (!FieldStorageConfig::loadByName($entity, $name)) {
    FieldStorageConfig::create(['field_name' => $name, 'entity_type' => $entity, 'type' => $type,
      'settings' => $settings, 'cardinality' => $cardinality, 'translatable' => TRUE])->save();
  }
}
function field($entity, $bundle, $name, $label, $settings = [], $translatable = FALSE, $required = FALSE) {
  if (!FieldConfig::loadByName($entity, $bundle, $name)) {
    FieldConfig::create(['field_name' => $name, 'entity_type' => $entity, 'bundle' => $bundle, 'label' => $label,
      'settings' => $settings, 'translatable' => $translatable, 'required' => $required])->save();
  }
  // show it in the form and on the page, in the order fields are added
  static $w = [];
  $w["$entity.$bundle"] = ($w["$entity.$bundle"] ?? 0) + 1;
  $form = \Drupal::service('entity_display.repository')->getFormDisplay($entity, $bundle, 'default');
  $view = \Drupal::service('entity_display.repository')->getViewDisplay($entity, $bundle, 'default');
  $type = FieldStorageConfig::loadByName($entity, $name)->getType();
  $widgets = ['entity_reference' => 'entity_reference_autocomplete', 'string' => 'string_textfield', 'text_long' => 'text_textarea',
    'link' => 'link_default', 'integer' => 'number', 'boolean' => 'boolean_checkbox', 'datetime' => 'datetime_default',
    'list_string' => 'options_select', 'string_long' => 'string_textarea'];
  $form->setComponent($name, ['type' => $widgets[$type] ?? NULL, 'weight' => $w["$entity.$bundle"]])->save();
  $formatters = ['entity_reference' => 'entity_reference_label', 'link' => 'link', 'datetime' => 'datetime_default', 'list_string' => 'list_default'];
  $comp = ['label' => 'inline', 'weight' => $w["$entity.$bundle"]];
  if (isset($formatters[$type])) $comp['type'] = $formatters[$type];
  if ($type === 'datetime') $comp['settings'] = ['format_type' => 'medium', 'timezone_override' => ''];
  $view->setComponent($name, $comp)->save();
}
function ref($entity, $bundle, $name, $label, $target_type, $target_bundles, $multiple = TRUE) {
  storage($entity, $name, 'entity_reference', ['target_type' => $target_type], $multiple ? -1 : 1);
  field($entity, $bundle, $name, $label, ['handler' => "default:$target_type", 'handler_settings' => ['target_bundles' => array_combine($target_bundles, $target_bundles)]]);
}
function vocab($id, $name, $description) {
  if (!Vocabulary::load($id)) Vocabulary::create(['vid' => $id, 'name' => $name, 'description' => $description])->save();
}
function ntype($id, $name, $description) {
  if (!NodeType::load($id)) {
    NodeType::create(['type' => $id, 'name' => $name, 'description' => $description, 'new_revision' => TRUE,
      'display_submitted' => FALSE])->save();
  }
}
function translatable($entity, $bundle, $on = TRUE) {
  $s = ContentLanguageSettings::loadByEntityTypeBundle($entity, $bundle);
  $s->setDefaultLangcode('site_default')->setLanguageAlterable(TRUE)->setThirdPartySetting('content_translation', 'enabled', $on)->save();
}

// ------------------------------------------------------------------ vocabularies
vocab('doc_type', 'Document type', 'Kinds of document the Commission publishes (press release, resolution, report...).');
vocab('country', 'Country', 'States parties to the African Charter.');
vocab('theme', 'Theme', 'Broad human rights themes.');
vocab('topic', 'Topic', 'Narrower subjects.');
vocab('session', 'Session', 'Ordinary, extraordinary and private sessions of the Commission.');
vocab('mechanism', 'Special mechanism', 'Special rapporteurs, working groups and committees.');
vocab('addressee', 'Addressee', 'Who a recommendation is addressed to.');
vocab('standard', 'Standard cited', 'Instruments and soft law that recommendations rely on.');

foreach (['doc_type', 'country', 'theme', 'topic', 'session', 'mechanism', 'addressee', 'standard'] as $v) {
  storage('taxonomy_term', 'field_source_id', 'string', ['max_length' => 128]);
  field('taxonomy_term', $v, 'field_source_id', 'Source id');
  translatable('taxonomy_term', $v);
}
storage('taxonomy_term', 'field_iso2', 'string', ['max_length' => 2]);
field('taxonomy_term', 'country', 'field_iso2', 'ISO code');
storage('taxonomy_term', 'field_number', 'integer');
field('taxonomy_term', 'session', 'field_number', 'Number');
storage('taxonomy_term', 'field_kind', 'string', ['max_length' => 64]);
field('taxonomy_term', 'session', 'field_kind', 'Kind');
storage('taxonomy_term', 'field_dates', 'string', ['max_length' => 128]);
field('taxonomy_term', 'session', 'field_dates', 'Dates');
storage('taxonomy_term', 'field_place', 'string', ['max_length' => 128]);
field('taxonomy_term', 'session', 'field_place', 'Place');
storage('taxonomy_term', 'field_format', 'string', ['max_length' => 64]);
field('taxonomy_term', 'session', 'field_format', 'Format');
storage('taxonomy_term', 'field_achpr_url', 'link');
field('taxonomy_term', 'session', 'field_achpr_url', 'Page on achpr.au.int', ['link_type' => 16, 'title' => 0]);
storage('taxonomy_term', 'field_short_name', 'string', ['max_length' => 255]);
field('taxonomy_term', 'mechanism', 'field_short_name', 'Short name', [], TRUE);

// ------------------------------------------------------------------ shared node fields
storage('node', 'field_source_id', 'string', ['max_length' => 128]);
storage('node', 'field_date', 'datetime', ['datetime_type' => 'date']);
storage('node', 'field_achpr_url', 'link');
storage('node', 'field_body', 'text_long');

// ------------------------------------------------------------------ Document
ntype('document', 'Document', 'A document published by the Commission: press release, resolution, report, communiqué...');
field('node', 'document', 'field_source_id', 'Source id', [], FALSE, TRUE);
field('node', 'document', 'field_body', 'Text', [], TRUE);
field('node', 'document', 'field_date', 'Date');
storage('node', 'field_date_precision', 'list_string', ['allowed_values' => ['day' => 'Day', 'year' => 'Year only']]);
field('node', 'document', 'field_date_precision', 'Date precision');
ref('node', 'document', 'field_doc_type', 'Type', 'taxonomy_term', ['doc_type'], FALSE);
ref('node', 'document', 'field_countries', 'Countries', 'taxonomy_term', ['country']);
ref('node', 'document', 'field_themes', 'Themes', 'taxonomy_term', ['theme']);
ref('node', 'document', 'field_topics', 'Topics', 'taxonomy_term', ['topic']);
ref('node', 'document', 'field_sessions', 'Sessions', 'taxonomy_term', ['session']);
ref('node', 'document', 'field_mechanisms', 'Special mechanisms', 'taxonomy_term', ['mechanism']);
field('node', 'document', 'field_achpr_url', 'Page on achpr.au.int', ['link_type' => 16, 'title' => 0]);
storage('node', 'field_files', 'link', [], -1);
field('node', 'document', 'field_files', 'Files', ['link_type' => 16, 'title' => 1]);
storage('node', 'field_langs_on_achpr', 'list_string', ['allowed_values' => ['en' => 'English', 'fr' => 'French', 'ar' => 'Arabic', 'pt' => 'Portuguese', 'es' => 'Spanish', 'sw' => 'Kiswahili']], -1);
field('node', 'document', 'field_langs_on_achpr', 'Languages on achpr.au.int');
storage('node', 'field_excerpt', 'string_long');
field('node', 'document', 'field_excerpt', 'Excerpt', [], TRUE);
storage('node', 'field_achpr_node', 'integer');
field('node', 'document', 'field_achpr_node', 'Node number on achpr.au.int');
storage('node', 'field_translation_kind', 'list_string', ['allowed_values' => ['original' => 'Original', 'official' => 'Official translation', 'machine' => 'Machine translation, not reviewed', 'reviewed' => 'Machine translation, reviewed']]);
field('node', 'document', 'field_translation_kind', 'Version', [], TRUE);
storage('node', 'field_translation_note', 'string', ['max_length' => 255]);
field('node', 'document', 'field_translation_note', 'Translation note', [], TRUE);
translatable('node', 'document');

// ------------------------------------------------------------------ Instrument
ntype('instrument', 'Instrument', 'A treaty or protocol, with its articles. Articles are anchored as #art-N in the text.');
field('node', 'instrument', 'field_source_id', 'Source id', [], FALSE, TRUE);
storage('node', 'field_short_name', 'string', ['max_length' => 255]);
field('node', 'instrument', 'field_short_name', 'Short name', [], TRUE);
field('node', 'instrument', 'field_body', 'Articles', [], TRUE);
field('node', 'instrument', 'field_achpr_url', 'Source', ['link_type' => 16, 'title' => 0]);
translatable('node', 'instrument');

// ------------------------------------------------------------------ Decision
ntype('decision', 'Decision', 'A decision on a communication. Paragraphs are anchored as #p1, #p2... in the text.');
field('node', 'decision', 'field_source_id', 'Source id', [], FALSE, TRUE);
storage('node', 'field_comm_numbers', 'string', ['max_length' => 32], -1);
field('node', 'decision', 'field_comm_numbers', 'Communication numbers');
field('node', 'decision', 'field_date', 'Date');
ref('node', 'decision', 'field_countries', 'Respondent states', 'taxonomy_term', ['country']);
storage('node', 'field_outcome', 'string', ['max_length' => 128], -1);
field('node', 'decision', 'field_outcome', 'Outcome');
storage('node', 'field_sessions_text', 'string', ['max_length' => 255], -1);
field('node', 'decision', 'field_sessions_text', 'Sessions (as written)');
field('node', 'decision', 'field_body', 'Text', [], TRUE);
field('node', 'decision', 'field_achpr_url', 'Page on achpr.au.int', ['link_type' => 16, 'title' => 0]);
storage('node', 'field_pdf_url', 'link');
field('node', 'decision', 'field_pdf_url', 'PDF', ['link_type' => 16, 'title' => 0]);
storage('node', 'field_from_scan', 'boolean');
field('node', 'decision', 'field_from_scan', 'Text read from a scan');
storage('node', 'field_paragraph_count', 'integer');
field('node', 'decision', 'field_paragraph_count', 'Paragraphs');
translatable('node', 'decision');

// ------------------------------------------------------------------ Citation (decision to decision)
ntype('citation', 'Citation', 'One decision citing another, at a given paragraph.');
field('node', 'citation', 'field_source_id', 'Source id', [], FALSE, TRUE);
ref('node', 'citation', 'field_from_decision', 'Citing decision', 'node', ['decision'], FALSE);
storage('node', 'field_from_paragraph', 'string', ['max_length' => 16]);
field('node', 'citation', 'field_from_paragraph', 'At paragraph');
ref('node', 'citation', 'field_to_decision', 'Cited decision', 'node', ['decision'], FALSE);
storage('node', 'field_to_communication', 'string', ['max_length' => 32]);
field('node', 'citation', 'field_to_communication', 'Cited communication');
storage('node', 'field_to_paragraph', 'string', ['max_length' => 16]);
field('node', 'citation', 'field_to_paragraph', 'Cited paragraph');
storage('node', 'field_quote', 'string_long');
field('node', 'citation', 'field_quote', 'Words of the citation');

// ------------------------------------------------------------------ Provision reference (decision to article)
ntype('provision_ref', 'Provision reference', 'A decision referring to an article of an instrument.');
field('node', 'provision_ref', 'field_source_id', 'Source id', [], FALSE, TRUE);
ref('node', 'provision_ref', 'field_from_decision', 'Decision', 'node', ['decision'], FALSE);
field('node', 'provision_ref', 'field_from_paragraph', 'At paragraph');
ref('node', 'provision_ref', 'field_instrument', 'Instrument', 'node', ['instrument'], FALSE);
storage('node', 'field_article', 'integer');
field('node', 'provision_ref', 'field_article', 'Article');
storage('node', 'field_sub', 'string', ['max_length' => 16]);
field('node', 'provision_ref', 'field_sub', 'Paragraph of the article');
field('node', 'provision_ref', 'field_quote', 'Words of the reference');

// ------------------------------------------------------------------ Recommendation
ntype('recommendation', 'Recommendation', 'A recommendation the Commission addressed to a state or another actor, read from a document.');
field('node', 'recommendation', 'field_source_id', 'Source id', [], FALSE, TRUE);
field('node', 'recommendation', 'field_body', 'Text', [], TRUE);
ref('node', 'recommendation', 'field_document', 'Document', 'node', ['document'], FALSE);
storage('node', 'field_heading', 'string', ['max_length' => 255]);
field('node', 'recommendation', 'field_heading', 'Heading in the document', [], TRUE);
storage('node', 'field_source_kind', 'string', ['max_length' => 64]);
field('node', 'recommendation', 'field_source_kind', 'Kind of source');
ref('node', 'recommendation', 'field_addressees', 'Addressed to', 'taxonomy_term', ['addressee']);
ref('node', 'recommendation', 'field_countries', 'Countries', 'taxonomy_term', ['country']);
ref('node', 'recommendation', 'field_standards', 'Standards cited', 'taxonomy_term', ['standard']);
storage('node', 'field_charter_articles', 'integer', [], -1);
field('node', 'recommendation', 'field_charter_articles', 'Charter articles');
ref('node', 'recommendation', 'field_themes', 'Themes', 'taxonomy_term', ['theme']);
ref('node', 'recommendation', 'field_topics', 'Topics', 'taxonomy_term', ['topic']);
storage('node', 'field_year', 'integer');
field('node', 'recommendation', 'field_year', 'Year');
translatable('node', 'recommendation');

// The basic page and article types that "standard" ships are not needed; leave them for now.
$out('Content model built: ' . count(NodeType::loadMultiple()) . ' content types, ' . count(Vocabulary::loadMultiple()) . ' vocabularies.');
