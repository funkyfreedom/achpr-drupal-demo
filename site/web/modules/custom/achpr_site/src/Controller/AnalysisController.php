<?php

namespace Drupal\achpr_site\Controller;

use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;

/**
 * The analysis page and the live data behind its two charts.
 *
 * Both data routes read straight from Drupal's content, so a new decision or
 * citation shows in the charts as soon as it is published.
 */
class AnalysisController extends ControllerBase {

  /** Year from a communication number such as "25/89" or "147/95-149/96". */
  protected static function yearFromNumber(?string $n): ?int {
    if ($n && preg_match('#\d+/(\d{2})(?!\d)#', $n, $m)) {
      $y = (int) $m[1];
      return $y > 50 ? 1900 + $y : 2000 + $y;
    }
    return NULL;
  }

  /** Nodes (decisions) and edges (citations) for the citation map. */
  public function citationData(): array {
    $storage = $this->entityTypeManager()->getStorage('node');
    $repo = \Drupal::service('entity.repository');
    $nodes = [];
    $ids = \Drupal::entityQuery('node')->accessCheck(TRUE)->condition('type', 'decision')->condition('status', 1)->execute();
    foreach ($storage->loadMultiple($ids) as $d) {
      $d = $repo->getTranslationFromContext($d);
      $nums = array_column($d->get('field_comm_numbers')->getValue(), 'value');
      $date = $d->get('field_date')->value;
      $nodes['n' . $d->id()] = [
        'id' => 'n' . $d->id(),
        'title' => $d->label(),
        'number' => implode(', ', $nums),
        'year' => $date ? (int) substr($date, 0, 4) : self::yearFromNumber($nums[0] ?? NULL),
        'state' => implode(', ', array_map(fn($t) => $t->label(), $d->get('field_countries')->referencedEntities())),
        'url' => $d->toUrl()->toString(),
        'inSample' => TRUE,
        'cites' => 0,
        'citedBy' => 0,
      ];
    }
    $edges = [];
    $seen = [];
    $cids = \Drupal::entityQuery('node')->accessCheck(TRUE)->condition('type', 'citation')->execute();
    foreach ($storage->loadMultiple($cids) as $c) {
      $from = $c->get('field_from_decision')->target_id;
      if (!$from || !isset($nodes['n' . $from])) {
        continue;
      }
      $s = 'n' . $from;
      $to = $c->get('field_to_decision')->target_id;
      $comm = trim((string) $c->get('field_to_communication')->value);
      if ($to && isset($nodes['n' . $to])) {
        $t = 'n' . $to;
      }
      elseif ($comm !== '') {
        // A decision outside the sample: one grey circle per communication number.
        $t = 'x' . preg_replace('/[^0-9a-z]+/i', '-', $comm);
        if (!isset($nodes[$t])) {
          $nodes[$t] = [
            'id' => $t, 'title' => (string) $this->t('Communication @n', ['@n' => $comm]), 'number' => $comm,
            'year' => self::yearFromNumber($comm), 'state' => '', 'url' => NULL, 'inSample' => FALSE, 'cites' => 0, 'citedBy' => 0,
          ];
        }
      }
      else {
        continue;
      }
      if ($s === $t) {
        continue;
      }
      $fp = (string) $c->get('field_from_paragraph')->value;
      $tp = (string) $c->get('field_to_paragraph')->value;
      $tp = ($tp !== '' && ctype_digit($tp)) ? 'p' . $tp : $tp;
      $key = "$s|$t|$fp|$tp";
      if (isset($seen[$key])) {
        continue;
      }
      $seen[$key] = TRUE;
      $pairKey = "$s|$t";
      if (!isset($seen[$pairKey])) {
        $seen[$pairKey] = TRUE;
        $nodes[$s]['cites']++;
        $nodes[$t]['citedBy']++;
      }
      $edges[] = [
        's' => $s, 't' => $t,
        'fromPara' => $fp, 'toPara' => $tp ?: NULL,
        'fromUrl' => $fp ? $nodes[$s]['url'] . '#' . $fp : $nodes[$s]['url'],
        'preview' => ($to && $tp) ? Url::fromRoute('achpr_site.paragraph', ['node' => $to, 'pid' => $tp])->toString() : NULL,
        'fromPreview' => $fp ? Url::fromRoute('achpr_site.paragraph', ['node' => $from, 'pid' => $fp])->toString() : NULL,
      ];
    }
    // Drop outside circles with no year: they cannot be placed on the time axis.
    $nodes = array_filter($nodes, fn($n) => $n['year'] !== NULL);
    $edges = array_values(array_filter($edges, fn($e) => isset($nodes[$e['s']], $nodes[$e['t']])));
    return ['nodes' => array_values($nodes), 'edges' => $edges];
  }

  /** Documents, decisions and recommendations per year. */
  public function activityData(): array {
    $db = \Drupal::database();
    $years = [];
    foreach (['document' => 'documents', 'decision' => 'decisions'] as $bundle => $key) {
      $q = $db->select('node_field_data', 'n');
      $q->join('node__field_date', 'd', 'd.entity_id = n.nid AND d.langcode = n.langcode');
      $q->addExpression('SUBSTR(d.field_date_value, 1, 4)', 'y');
      $q->addExpression('COUNT(DISTINCT n.nid)', 'c');
      $q->condition('n.type', $bundle)->condition('n.status', 1)->condition('n.default_langcode', 1)->groupBy('y');
      foreach ($q->execute() as $r) {
        $years[(int) $r->y][$key] = (int) $r->c;
      }
    }
    $q = $db->select('node_field_data', 'n');
    $q->join('node__field_year', 'y', 'y.entity_id = n.nid AND y.langcode = n.langcode');
    $q->addField('y', 'field_year_value', 'y');
    $q->addExpression('COUNT(DISTINCT n.nid)', 'c');
    $q->condition('n.type', 'recommendation')->condition('n.status', 1)->condition('n.default_langcode', 1)->groupBy('y.field_year_value');
    foreach ($q->execute() as $r) {
      $years[(int) $r->y]['recommendations'] = (int) $r->c;
    }
    ksort($years);
    $out = [];
    if ($years) {
      $y0 = min(array_keys($years));
      $y1 = max(array_keys($years));
      for ($y = $y0; $y <= $y1; $y++) {
        $out[] = ['year' => $y, 'documents' => $years[$y]['documents'] ?? 0, 'decisions' => $years[$y]['decisions'] ?? 0, 'recommendations' => $years[$y]['recommendations'] ?? 0];
      }
    }
    return $out;
  }

  protected function json(array $data) {
    $r = new CacheableJsonResponse($data);
    $r->addCacheableDependency((new CacheableMetadata())->setCacheTags(['node_list'])->setCacheContexts(['languages:language_content', 'languages:language_interface']));
    return $r;
  }

  public function citations() {
    return $this->json($this->citationData());
  }

  public function activity() {
    return $this->json($this->activityData());
  }

  public function page() {
    $cit = $this->citationData();
    $act = $this->activityData();
    $in = count(array_filter($cit['nodes'], fn($n) => $n['inSample']));
    $out = count($cit['nodes']) - $in;

    // Table versions of both charts, for screen readers and for checking the figures.
    $byId = array_column($cit['nodes'], NULL, 'id');
    $rows = [];
    $sorted = $cit['nodes'];
    usort($sorted, fn($a, $b) => [$b['citedBy'], $a['year']] <=> [$a['citedBy'], $b['year']]);
    foreach ($sorted as $n) {
      $rows[] = [
        $n['url'] ? ['data' => ['#type' => 'link', '#title' => $n['title'], '#url' => Url::fromUserInput($n['url'])]] : $n['title'],
        $n['year'], $n['citedBy'], $n['cites'],
        $n['inSample'] ? $this->t('Yes') : $this->t('No'),
      ];
    }
    $arows = array_map(fn($r) => [$r['year'], $r['documents'], $r['decisions'], $r['recommendations']], array_filter($act, fn($r) => $r['documents'] + $r['decisions'] + $r['recommendations'] > 0));

    return [
      '#attached' => [
        'library' => ['achpr_site/analysis'],
        'drupalSettings' => ['achprAnalysis' => [
          'citations' => Url::fromRoute('achpr_site.data_citations')->toString(),
          'activity' => Url::fromRoute('achpr_site.data_activity')->toString(),
          'labels' => [
            'citedBy' => (string) $this->t('cited by'), 'cites' => (string) $this->t('cites'),
            'outside' => (string) $this->t('Not in this sample'), 'openDecision' => (string) $this->t('Open the decision'),
            'citesHead' => (string) $this->t('This decision cites'), 'citedByHead' => (string) $this->t('Cited by'),
            'para' => (string) $this->t('paragraph'), 'noText' => (string) $this->t('The cited paragraph is not identified.'),
            'documents' => (string) $this->t('Documents'), 'decisions' => (string) $this->t('Decisions'), 'recommendations' => (string) $this->t('Recommendations'),
            'pick' => (string) $this->t('Select a circle to see its citations and read the cited paragraphs.'),
          ],
        ]],
      ],
      '#cache' => ['tags' => ['node_list'], 'contexts' => ['languages:language_interface', 'languages:language_content']],
      'intro' => ['#markup' => '<p class="achpr-lead">' . $this->t('Two charts drawn from the live content of this site. When a decision or a citation is added and published, both update by themselves.') . '</p>'],
      'map' => [
        '#type' => 'container', '#attributes' => ['class' => ['achpr-viz', 'viz-root']],
        'h' => ['#markup' => '<h2 id="map-h">' . $this->t('How the decisions cite each other') . '</h2><p>' . $this->t('@in decisions in this sample and @out decisions they cite from outside it, linked by @e citations. Each circle sits at its year; the bigger the circle, the more often it is cited. Select a circle to draw its links and read the cited paragraphs.', ['@in' => $in, '@out' => $out, '@e' => count($cit['edges'])]) . '</p>'],
        'legend' => ['#markup' => '<p class="viz-legend" aria-hidden="true"><span><i class="sw in"></i>' . $this->t('In this sample') . '</span><span><i class="sw out"></i>' . $this->t('Outside the sample') . '</span><span><i class="sw sz"></i>' . $this->t('Size: times cited') . '</span></p>'],
        'box' => ['#markup' => '<div class="viz-map-wrap"><div class="viz-map" id="achpr-map" role="group" aria-labelledby="map-h"></div><aside class="viz-panel" id="achpr-panel" aria-live="polite"></aside></div>'],
        'table' => [
          '#type' => 'details', '#title' => $this->t('Show the figures as a table'),
          't' => ['#type' => 'table', '#header' => [$this->t('Decision'), $this->t('Year'), $this->t('Cited by'), $this->t('Cites'), $this->t('In this sample')], '#rows' => $rows, '#attributes' => ['class' => ['viz-table']]],
        ],
      ],
      'activity' => [
        '#type' => 'container', '#attributes' => ['class' => ['achpr-viz', 'viz-root']],
        'h' => ['#markup' => '<h2 id="act-h">' . $this->t('Activity by year') . '</h2><p>' . $this->t('Documents published, decisions adopted and recommendations made each year in this sample. Each count has its own chart and its own scale, so the three can be compared by shape, not height. The full site would show every year since 1987.') . '</p>'],
        'box' => ['#markup' => '<div class="viz-act" id="achpr-activity" role="group" aria-labelledby="act-h"></div>'],
        'table' => [
          '#type' => 'details', '#title' => $this->t('Show the figures as a table'),
          't' => ['#type' => 'table', '#header' => [$this->t('Year'), $this->t('Documents'), $this->t('Decisions'), $this->t('Recommendations')], '#rows' => $arows, '#attributes' => ['class' => ['viz-table']]],
        ],
      ],
    ];
  }

}
