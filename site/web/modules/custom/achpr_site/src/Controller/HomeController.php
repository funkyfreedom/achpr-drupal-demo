<?php

namespace Drupal\achpr_site\Controller;

use Drupal\Component\Utility\Html;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Render\Markup;
use Drupal\Core\Url;

/**
 * Front page: a hero with search and the figures, ways in, latest documents,
 * latest news, and the case law at a glance.
 */
class HomeController extends ControllerBase {

  /** Document types shown as news; the other list shows everything else. */
  public const NEWS = ['Press Releases', 'Statements', 'Final Communiqués', 'Communiqués', 'Media Advisories', 'Announcements'];

  protected function count(string $bundle): int {
    return (int) \Drupal::entityQuery('node')->accessCheck(TRUE)->condition('type', $bundle)->condition('status', 1)->condition('default_langcode', 1)->count()->execute();
  }

  protected function latest(array $types = [], bool $exclude = FALSE): string {
    $q = \Drupal::entityQuery('node')->accessCheck(TRUE)->condition('type', 'document')->condition('status', 1)->sort('field_date', 'DESC')->range(0, 5);
    if ($types) {
      $q->condition('field_doc_type.entity.name', $types, $exclude ? 'NOT IN' : 'IN');
    }
    $repo = \Drupal::service('entity.repository');
    $out = '';
    foreach ($this->entityTypeManager()->getStorage('node')->loadMultiple($q->execute()) as $n) {
      $n = $repo->getTranslationFromContext($n);
      $date = $n->get('field_date')->value ? \Drupal::service('date.formatter')->format(strtotime($n->get('field_date')->value . 'T12:00:00'), 'custom', 'j M Y') : '';
      $type = $n->get('field_doc_type')->entity?->label() ?? '';
      $out .= '<li><a href="' . $n->toUrl()->toString() . '" hreflang="' . $n->language()->getId() . '">' . Html::escape($n->label()) . '</a><small>' . Html::escape(trim("$date · $type", ' ·')) . '</small></li>';
    }
    return $out;
  }

  public function page() {
    $u = fn($p) => Url::fromUserInput($p)->toString();
    $docs = $this->count('document');
    $decisions = $this->count('decision');
    $recs = $this->count('recommendation');
    $citations = (int) \Drupal::entityQuery('node')->accessCheck(TRUE)->condition('type', 'citation')->count()->execute();
    $icon = [
      'library' => '<path d="M5 4h3v16H5zM10 4h3v16h-3zM15.5 4.6l2.9-.8 3.6 15.4-2.9.8z"/>',
      'decisions' => '<path d="M3 9l9-5 9 5M5 10v8M9.5 10v8M14.5 10v8M19 10v8M3 20h18"/>',
      'recs' => '<path d="M9 11l2 2 4-4M5 3h14v18H5zM8 17h8"/>',
      'news' => '<path d="M4 6h12v13H6a2 2 0 01-2-2zM16 9h4v8a2 2 0 01-2 2h-2M7.5 9.5h5M7.5 13h5M7.5 16h3"/>',
      'search' => '<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.3-4.3"/>',
      'analysis' => '<path d="M4 20h16M7 16v-5M12 16V6M17 16v-8"/>',
    ];
    $tile = fn($k, $path, $title, $text, $go) => '<a class="tile" href="' . $u($path) . '"><span class="ic"><svg viewBox="0 0 24 24" aria-hidden="true">' . $icon[$k] . '</svg></span><h3>' . $title . '</h3><p>' . $text . '</p><span class="go">' . $go . ' →</span></a>';
    $stat = fn($n, $label, $sub, $path) => '<a class="stat" href="' . $u($path) . '"><b>' . $n . '</b><span>' . $label . '</span><small>' . $sub . '</small></a>';

    $html = '<section class="hero"><div class="wrap"><div>'
      . '<span class="eyebrow">' . $this->t('Demonstration for the African Commission') . '</span>'
      . '<h1>' . $this->t('The record of the African Commission, open to everyone') . '</h1>'
      . '<p class="lede">' . $this->t('Resolutions, decisions, reports and recommendations, searchable in four languages, with each decision linked to the decisions and Charter articles it cites.') . '</p>'
      . '<form class="hero-search" role="search" action="' . Url::fromRoute('achpr_site.search')->toString() . '" method="get"><label class="visually-hidden" for="hero-q">' . $this->t('Search the documents') . '</label>'
      . '<input id="hero-q" type="search" name="q" placeholder="' . Html::escape((string) $this->t('Search: torture, fair trial, Kenya…')) . '"><button type="submit">' . $this->t('Search') . '</button></form>'
      . '<p class="hero-hints">' . $this->t('Try') . ' '
      . implode('', array_map(fn($pair) => '<a href="' . Url::fromRoute('achpr_site.search', [], ['query' => ['q' => $pair[0]]])->toString() . '">' . $pair[1] . '</a>', [
        ['torture', $this->t('torture')], ['women', $this->t('women')], ['freedom of expression', $this->t('freedom of expression')],
      ])) . '</p>'
      . '</div><div class="stats">'
      . $stat($docs, $this->t('Documents'), $this->t('in the library'), '/library')
      . $stat($decisions, $this->t('Decisions'), $this->t('on communications'), '/decisions')
      . $stat($recs, $this->t('Recommendations'), $this->t('to States and others'), '/recommendations')
      . $stat($citations, $this->t('Citations'), $this->t('between decisions'), '/analysis')
      . '</div></div></section>';

    $html .= '<section class="band"><div class="wrap"><div class="band-head"><div><span class="kicker">' . $this->t('Ways in') . '</span><h2>' . $this->t('Find what the Commission said, decided and asked') . '</h2></div></div><div class="tiles">'
      . $tile('library', '/library', $this->t('Library'), $this->t('Every document type in one place, filtered by type, country and theme.'), $this->t('Browse the library'))
      . $tile('decisions', '/decisions', $this->t('Decisions'), $this->t('Decisions on communications, paragraph by paragraph, with what each one cites.'), $this->t('Read the decisions'))
      . $tile('recs', '/recommendations', $this->t('Recommendations'), $this->t('What the Commission asked States and others to do, with links to the source.'), $this->t('See the recommendations'))
      . $tile('news', '/news', $this->t('News'), $this->t('Press releases, communiqués and statements, newest first.'), $this->t('Read the news'))
      . $tile('search', '/search', $this->t('Search'), $this->t('Full text in four languages, with filters that count as you go.'), $this->t('Start a search'))
      . $tile('analysis', '/analysis', $this->t('Analysis'), $this->t('How the decisions cite each other, and the Commission’s activity year by year.'), $this->t('Open the analysis'))
      . '</div></div></section>';

    $html .= '<section class="band paper"><div class="wrap split"><div>'
      . '<div class="band-head"><div><span class="kicker">' . $this->t('Library') . '</span><h2>' . $this->t('Latest documents') . '</h2></div><a href="' . $u('/library') . '">' . $this->t('All documents') . ' →</a></div>'
      . '<ul class="list">' . $this->latest(self::NEWS, TRUE) . '</ul></div><div>'
      . '<div class="callout"><span class="kicker" style="color:var(--gold2)">' . $this->t('Case law at a glance') . '</span><h3>' . $this->t('How the decisions cite each other') . '</h3>'
      . '<p>' . $this->t('Every citation between decisions is linked. Select a decision to see what it relies on, and read the cited paragraph in place.') . '</p>'
      . '<div class="nums"><div><b>' . $decisions . '</b><span>' . $this->t('decisions') . '</span></div><div><b>' . $citations . '</b><span>' . $this->t('citations') . '</span></div></div>'
      . '<a class="achpr-btn" href="' . $u('/analysis') . '">' . $this->t('Open the citation map') . '</a></div>'
      . '<div class="band-head" style="margin-top:28px"><div><span class="kicker">' . $this->t('News') . '</span><h2>' . $this->t('Latest news') . '</h2></div><a href="' . $u('/news') . '">' . $this->t('All news') . ' →</a></div>'
      . '<ul class="list">' . $this->latest(self::NEWS) . '</ul>'
      . '</div></div></section>';

    return [
      '#markup' => Markup::create($html),
      '#cache' => ['tags' => ['node_list'], 'contexts' => ['languages:language_interface', 'languages:language_content']],
    ];
  }

}
