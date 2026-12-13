<?php

namespace Drupal\achpr_site\Controller;

use Drupal\Core\Controller\ControllerBase;

/**
 * Accessibility statement, linked from every page's footer.
 */
class AccessibilityController extends ControllerBase {

  public function page() {
    $p = fn($t) => '<p>' . $t . '</p>';
    $h = fn($t) => '<h2>' . $t . '</h2>';
    $li = fn(array $items) => '<ul>' . implode('', array_map(fn($i) => '<li>' . $i . '</li>', $items)) . '</ul>';
    return [
      '#markup' => '<div class="achpr-a11y">'
        . $p($this->t('This demonstration aims to meet the Web Content Accessibility Guidelines (WCAG) 2.2 at level AA, so that anyone can find and read the African Commission\'s documents, including people who use a screen reader, a keyboard, a magnifier or a phone.'))
        . $h($this->t('What we have done'))
        . $li([
          $this->t('Every page works with the keyboard alone, with a "skip to main content" link and a visible focus.'),
          $this->t('Pages are in English, French, Portuguese and Arabic. Each text carries its language, and Arabic reads right to left, so screen readers pronounce it correctly.'),
          $this->t('When a text is not yet translated, the page says so and shows the original; machine translations are labelled.'),
          $this->t('Both charts on the analysis page have a table version with the same figures.'),
          $this->t('Search results announce their number, and filters are plain links that work without JavaScript.'),
          $this->t('Colours meet contrast requirements for text, and nothing relies on colour alone.'),
          $this->t('The layout adapts to phones, and text can be enlarged to 200% without losing content.'),
        ])
        . $h($this->t('Known limits'))
        . $li([
          $this->t('Some older documents come from scanned PDFs; their text may contain recognition errors. The original PDF is always linked.'),
          $this->t('Portuguese pages show the interface in Portuguese but most texts in their original language for now.'),
          $this->t('The citation map on the analysis page is easier to use with a mouse; its table version gives the same information.'),
        ])
        . $h($this->t('Tell us about a problem'))
        . $p($this->t('If something on this site is hard to use, please write to the team that built this demonstration at <a href="mailto:@mail">@mail</a>. We aim to reply within five working days.', ['@mail' => 'daniel@thepowerofdocumentation.org']))
        . $p($this->t('This statement was last reviewed on 13 December 2026.'))
        . '</div>',
      '#cache' => ['contexts' => ['languages:language_interface']],
    ];
  }

}
