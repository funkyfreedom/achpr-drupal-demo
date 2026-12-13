<?php

namespace Drupal\achpr_site\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;

/**
 * Front page: what the site holds, where to start, and the latest documents.
 */
class HomeController extends ControllerBase {

  protected function count(string $bundle): int {
    return (int) \Drupal::entityQuery('node')->accessCheck(TRUE)->condition('type', $bundle)->condition('status', 1)->condition('default_langcode', 1)->count()->execute();
  }

  public function page() {
    $cards = [
      ['library', $this->t('Library'), $this->count('document'), $this->t('Resolutions, reports, communiqués, state reports and more.')],
      ['decisions', $this->t('Decisions'), $this->count('decision'), $this->t('Decisions on communications, paragraph by paragraph, with what each one cites.')],
      ['recommendations', $this->t('Recommendations'), $this->count('recommendation'), $this->t('What the Commission asked States and others to do.')],
      ['news', $this->t('News'), NULL, $this->t('Press releases, communiqués and statements.')],
    ];
    $items = [];
    foreach ($cards as [$path, $label, $n, $text]) {
      $items[] = [
        '#type' => 'inline_template',
        '#template' => '<a class="achpr-card" href="{{ url }}"><span class="n">{{ n }}</span><span class="t">{{ label }}</span><span class="d">{{ text }}</span></a>',
        '#context' => ['url' => Url::fromUserInput('/' . $path)->toString(), 'n' => $n, 'label' => $label, 'text' => $text],
      ];
    }
    $ids = \Drupal::entityQuery('node')->accessCheck(TRUE)->condition('type', 'document')->condition('status', 1)->sort('field_date', 'DESC')->range(0, 8)->execute();
    $latest = [];
    $repo = \Drupal::service('entity.repository');
    foreach ($this->entityTypeManager()->getStorage('node')->loadMultiple($ids) as $n) {
      $n = $repo->getTranslationFromContext($n);
      $latest[] = [
        '#type' => 'inline_template',
        '#template' => '<a href="{{ url }}">{{ title }}</a> <small>{{ date }} · {{ type }}</small>',
        '#context' => ['url' => $n->toUrl()->toString(), 'title' => $n->label(), 'date' => $n->get('field_date')->value, 'type' => $n->get('field_doc_type')->entity?->label()],
      ];
    }
    return [
      'intro' => ['#markup' => '<p class="achpr-lead">' . $this->t('This demonstration rebuilds a sample of the African Commission\'s documents in Drupal: about one hundred documents, fourteen decisions and the recommendations inside them, in English, French, Portuguese and Arabic.') . '</p>'],
      'cards' => ['#theme' => 'item_list', '#items' => $items, '#attributes' => ['class' => ['achpr-cards']]],
      'latest' => ['#theme' => 'item_list', '#title' => $this->t('Latest documents'), '#items' => $latest, '#attributes' => ['class' => ['achpr-latest']]],
      '#cache' => ['tags' => ['node_list'], 'contexts' => ['languages:language_interface', 'languages:language_content']],
    ];
  }

}
