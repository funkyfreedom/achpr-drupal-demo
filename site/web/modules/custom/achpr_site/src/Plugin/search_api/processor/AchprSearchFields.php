<?php

namespace Drupal\achpr_site\Plugin\search_api\processor;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\node\NodeInterface;
use Drupal\search_api\Attribute\SearchApiProcessor;
use Drupal\search_api\Datasource\DatasourceInterface;
use Drupal\search_api\Item\ItemInterface;
use Drupal\search_api\Processor\ProcessorPluginBase;
use Drupal\search_api\Processor\ProcessorProperty;

/**
 * Flat, ready-to-filter fields for the search page.
 *
 * The search page asks Meilisearch directly for results and facet counts, so
 * each record carries plain labels (type, countries, themes, sessions), its
 * year, its plain text, and which languages it exists in. The last two let the
 * page show a translation when one exists and the original otherwise.
 */
#[SearchApiProcessor(
  id: 'achpr_search_fields',
  label: new TranslatableMarkup('ACHPR search fields'),
  description: new TranslatableMarkup('Plain labels, year, text and languages for the search page.'),
  stages: ['add_properties' => 0],
)]
class AchprSearchFields extends ProcessorPluginBase {

  protected const PROPS = [
    'achpr_text' => ['Plain text', 'text'],
    'achpr_kind' => ['Kind of record', 'string'],
    'achpr_type' => ['Document type', 'string'],
    'achpr_countries' => ['Countries', 'string'],
    'achpr_themes' => ['Themes', 'string'],
    'achpr_sessions' => ['Sessions', 'string'],
    'achpr_year' => ['Year', 'integer'],
    'achpr_date' => ['Date', 'string'],
    'achpr_nid' => ['Record id', 'integer'],
    'achpr_url' => ['Path', 'string'],
    'achpr_translations' => ['Languages the record exists in', 'string'],
    'achpr_is_default' => ['Is the original language', 'boolean'],
    'achpr_machine' => ['Machine translation', 'boolean'],
  ];

  public function getPropertyDefinitions(?DatasourceInterface $datasource = NULL) {
    $properties = [];
    if (!$datasource) {
      foreach (self::PROPS as $id => [$label, $type]) {
        $properties[$id] = new ProcessorProperty([
          'label' => $label, 'type' => $type, 'processor_id' => $this->getPluginId(),
          'is_list' => in_array($id, ['achpr_countries', 'achpr_themes', 'achpr_sessions', 'achpr_translations'], TRUE),
        ]);
      }
    }
    return $properties;
  }

  public function addFieldValues(ItemInterface $item) {
    $node = $item->getOriginalObject()->getValue();
    if (!$node instanceof NodeInterface) {
      return;
    }
    $labels = function (string $field) use ($node) {
      if (!$node->hasField($field)) {
        return [];
      }
      return array_values(array_unique(array_map(fn($t) => $t->label(), $node->get($field)->referencedEntities())));
    };
    $html = $node->hasField('field_body') ? (string) $node->get('field_body')->value : '';
    $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    $date = $node->hasField('field_date') ? (string) $node->get('field_date')->value : '';
    $values = [
      // Meilisearch indexes long fields fine, but very long texts slow indexing
      // for no gain in a demo; the first 40,000 characters are kept.
      'achpr_text' => mb_substr($text, 0, 40000),
      'achpr_kind' => $node->bundle(),
      'achpr_type' => $node->bundle() === 'decision' ? 'Decisions on Communications' : ($node->hasField('field_doc_type') ? ($node->get('field_doc_type')->entity?->label() ?? '') : ''),
      'achpr_countries' => $labels('field_countries'),
      'achpr_themes' => $labels('field_themes'),
      'achpr_sessions' => $labels('field_sessions'),
      'achpr_year' => $date ? (int) substr($date, 0, 4) : NULL,
      'achpr_date' => $date,
      'achpr_nid' => (int) $node->id(),
      'achpr_url' => $node->toUrl()->toString(),
      'achpr_translations' => array_keys($node->getTranslationLanguages()),
      'achpr_is_default' => $node->isDefaultTranslation(),
      'achpr_machine' => $node->hasField('field_translation_kind') && $node->get('field_translation_kind')->value === 'machine',
    ];
    foreach ($values as $prop => $value) {
      $fields = $this->getFieldsHelper()->filterForPropertyPath($item->getFields(FALSE), NULL, $prop);
      foreach ($fields as $field) {
        foreach ((array) $value as $v) {
          if ($v !== NULL && $v !== '') {
            $field->addValue($v);
          }
        }
      }
    }
  }

}
