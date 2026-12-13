<?php

namespace Drupal\achpr_site\Controller;

use Drupal\Component\Utility\Html;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Site\Settings;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\Request;

/**
 * Search page: full text and facets, answered by Meilisearch.
 *
 * Drupal's Search API keeps the "achpr_content" index filled. This page asks
 * Meilisearch directly, because Meilisearch counts facet values itself and the
 * Drupal facets module does not support the Meilisearch backend.
 *
 * Language rule: a visitor reading in French sees the French version of a
 * record when one exists, and the original otherwise. Each record appears once.
 */
class SearchController extends ControllerBase {

  public const INDEX = 'achpr_content';
  public const FACETS = ['type', 'year', 'countries', 'themes', 'sessions'];

  /** Meilisearch client, or NULL when not configured. */
  public static function client(): ?\Meilisearch\Client {
    $host = Settings::get('achpr_meili_host');
    $key = Settings::get('achpr_meili_key');
    return $host ? new \Meilisearch\Client($host, $key ?: NULL) : NULL;
  }

  public static function quote(string $v): string {
    return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $v) . '"';
  }

  /** The filter that keeps one version per record: this language, or the original. */
  public static function languageFilter(string $lang): string {
    $l = self::quote($lang);
    return "(search_api_language = $l OR (is_default = true AND NOT translations = $l))";
  }

  /**
   * Runs one search. Shared by the page and by tools/drupal/check_search.php.
   */
  public static function run(string $q, array $selected, string $lang, int $page = 0, int $limit = 20): array {
    $filters = [self::languageFilter($lang)];
    foreach ($selected as $facet => $value) {
      if (in_array($facet, self::FACETS, TRUE) && $value !== '') {
        $filters[] = $facet === 'year' ? 'year = ' . (int) $value : $facet . ' = ' . self::quote($value);
      }
    }
    $options = [
      'filter' => implode(' AND ', $filters),
      'facets' => self::FACETS,
      'limit' => $limit,
      'offset' => $page * $limit,
      'attributesToRetrieve' => ['title', 'url', 'type', 'date', 'year', 'countries', 'search_api_language', 'machine', 'kind'],
      'attributesToHighlight' => ['title', 'text'],
      'attributesToCrop' => ['text'],
      'cropLength' => 36,
      'highlightPreTag' => '[[mark]]',
      'highlightPostTag' => '[[/mark]]',
    ];
    if (trim($q) === '') {
      $options['sort'] = ['date:desc'];
    }
    $t = microtime(TRUE);
    $r = self::client()->index(self::INDEX)->search($q, $options);
    return [
      'hits' => $r->getHits(),
      'total' => $r->getEstimatedTotalHits() ?? count($r->getHits()),
      'facets' => $r->getFacetDistribution() ?? [],
      'engine_ms' => $r->getProcessingTimeMs(),
      'total_ms' => (int) round((microtime(TRUE) - $t) * 1000),
    ];
  }

  protected static function marked(?string $s): string {
    return str_replace(['[[mark]]', '[[/mark]]'], ['<mark>', '</mark>'], Html::escape((string) $s));
  }

  public function page(Request $request) {
    $lang = \Drupal::languageManager()->getCurrentLanguage()->getId();
    $q = mb_substr(trim((string) $request->query->get('q', '')), 0, 200);
    $page = max(0, (int) $request->query->get('page', 0));
    $selected = [];
    foreach (self::FACETS as $f) {
      $v = trim((string) $request->query->get($f, ''));
      if ($v !== '') {
        $selected[$f] = mb_substr($v, 0, 200);
      }
    }
    $build = ['#cache' => ['contexts' => ['url.query_args', 'languages:language_interface'], 'tags' => ['node_list'], 'max-age' => 300]];
    $here = Url::fromRoute('achpr_site.search');
    $link = function (array $params) use ($here) {
      $params = array_filter($params, fn($v) => $v !== '' && $v !== NULL);
      return (clone $here)->setOption('query', $params)->toString();
    };
    $base = array_filter(['q' => $q] + $selected);

    $form = '<form class="achpr-search-form" role="search" method="get" action="' . Html::escape($here->toString()) . '">'
      . '<label for="achpr-q">' . $this->t('Search the documents') . '</label>'
      . '<div class="row"><input type="search" id="achpr-q" name="q" value="' . Html::escape($q) . '" placeholder="' . Html::escape($this->t('For example: torture, fair trial, Kenya')) . '">';
    foreach ($selected as $f => $v) {
      $form .= '<input type="hidden" name="' . $f . '" value="' . Html::escape($v) . '">';
    }
    $form .= '<button type="submit" class="achpr-btn">' . $this->t('Search') . '</button></div></form>';
    $build['form'] = ['#markup' => $form, '#allowed_tags' => ['form', 'label', 'div', 'input', 'button']];

    if (!self::client()) {
      $build['off'] = ['#markup' => '<p class="achpr-langnote fallback">' . $this->t('Search is not configured on this copy of the site.') . '</p>'];
      return $build;
    }
    try {
      $res = self::run($q, $selected, $lang, $page);
    }
    catch (\Throwable $e) {
      \Drupal::logger('achpr_search')->error($e->getMessage());
      $build['off'] = ['#markup' => '<p class="achpr-langnote fallback">' . $this->t('Search is not available right now. Please try again in a moment.') . '</p>'];
      $build['#cache']['max-age'] = 0;
      return $build;
    }

    $labels = ['type' => $this->t('Type'), 'year' => $this->t('Year'), 'countries' => $this->t('Country'), 'themes' => $this->t('Theme'), 'sessions' => $this->t('Session')];
    // Active filters, each removable.
    $chips = '';
    foreach ($selected as $f => $v) {
      $rest = $base;
      unset($rest[$f]);
      $chips .= '<a class="achpr-chip" href="' . Html::escape($link($rest)) . '">' . Html::escape($labels[$f] . ': ' . $v) . ' <span aria-hidden="true">×</span><span class="visually-hidden">' . $this->t('remove') . '</span></a> ';
    }
    // Facets, most frequent first (years newest first).
    $facets = '';
    foreach (self::FACETS as $f) {
      if (isset($selected[$f]) || empty($res['facets'][$f])) {
        continue;
      }
      $dist = $res['facets'][$f];
      $f === 'year' ? krsort($dist, SORT_NUMERIC) : arsort($dist);
      $items = '';
      $i = 0;
      foreach ($dist as $value => $count) {
        $cls = ++$i > 8 ? ' class="more"' : '';
        $items .= '<li' . $cls . '><a href="' . Html::escape($link($base + [$f => $value, 'page' => ''])) . '">' . Html::escape((string) $value) . '</a> <span class="n">' . (int) $count . '</span></li>';
      }
      $more = count($dist) > 8 ? '<button type="button" class="achpr-more" aria-expanded="false">' . $this->t('Show all @n', ['@n' => count($dist)]) . '</button>' : '';
      $facets .= '<section class="achpr-facet"><h2>' . $labels[$f] . '</h2><ul>' . $items . '</ul>' . $more . '</section>';
    }
    // Results.
    $list = '';
    foreach ($res['hits'] as $h) {
      $fm = $h['_formatted'] ?? [];
      $meta = array_filter([$h['type'] ?? '', $h['date'] ?? '', is_array($h['countries'] ?? NULL) ? implode(', ', $h['countries']) : ($h['countries'] ?? '')]);
      $badge = '';
      if (($h['search_api_language'] ?? '') !== $lang) {
        $badge = '<span class="achpr-badge">' . Html::escape(\Drupal::languageManager()->getLanguage($h['search_api_language'] ?? 'en')?->getName() ?? '') . '</span>';
      }
      elseif (!empty($h['machine'])) {
        $badge = '<span class="achpr-badge">' . $this->t('Machine translation') . '</span>';
      }
      $list .= '<li class="achpr-hit"><h3><a href="' . Html::escape($h['url'] ?? '#') . '" hreflang="' . Html::escape($h['search_api_language'] ?? '') . '">' . self::marked($fm['title'] ?? $h['title'] ?? '') . '</a> ' . $badge . '</h3>'
        . '<p class="meta">' . Html::escape(implode(' · ', $meta)) . '</p>'
        . (!empty($fm['text']) ? '<p class="snip" dir="auto">' . self::marked($fm['text']) . '</p>' : '') . '</li>';
    }
    $summary = $this->formatPlural($res['total'], '1 result', '@count results') . ' · ' . $this->t('@ms ms', ['@ms' => $res['total_ms']]);
    $pager = '';
    $pages = (int) ceil($res['total'] / 20);
    if ($pages > 1) {
      $pager = '<nav class="achpr-pager" aria-label="' . $this->t('Pages') . '">'
        . ($page > 0 ? '<a href="' . Html::escape($link($base + ['page' => $page - 1])) . '">' . $this->t('Previous') . '</a>' : '')
        . '<span>' . $this->t('Page @p of @n', ['@p' => $page + 1, '@n' => $pages]) . '</span>'
        . ($page + 1 < $pages ? '<a href="' . Html::escape($link($base + ['page' => $page + 1])) . '">' . $this->t('Next') . '</a>' : '')
        . '</nav>';
    }
    $build['results'] = [
      '#markup' => '<div class="achpr-search">'
        . '<aside class="achpr-facets" aria-label="' . $this->t('Filters') . '">' . $facets . '</aside>'
        . '<div class="achpr-results"><p class="achpr-summary" role="status">' . $summary . '</p>'
        . ($chips ? '<p class="achpr-chips">' . $chips . '</p>' : '')
        . ($list ? '<ol class="achpr-hits">' . $list . '</ol>' : '<p>' . $this->t('Nothing matches. Try fewer words or remove a filter.') . '</p>')
        . $pager . '</div></div>',
      '#allowed_tags' => ['div', 'aside', 'section', 'h2', 'h3', 'ul', 'ol', 'li', 'a', 'span', 'p', 'mark', 'button', 'nav'],
    ];
    $build['#attached']['library'][] = 'achpr_site/search';
    return $build;
  }

}
