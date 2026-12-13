<?php

namespace Drupal\achpr_site\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;

/**
 * Footer: what this site is, where the documents come from, accessibility.
 */
#[Block(id: 'achpr_footer', admin_label: new TranslatableMarkup('ACHPR footer'))]
class AchprFooterBlock extends BlockBase {

  public function build() {
    $a11y = Url::fromRoute('achpr_site.accessibility')->toString();
    return [
      '#markup' => '<div class="achpr-footer">'
        . '<p>' . $this->t('A demonstration of how the documents of the African Commission on Human and Peoples\' Rights could be published with Drupal. The authoritative versions are on <a href=":url">achpr.au.int</a>.', [':url' => 'https://achpr.au.int']) . '</p>'
        . '<p><a href="' . $a11y . '">' . $this->t('Accessibility statement') . '</a> · ' . $this->t('Built with Drupal, Meilisearch and open data') . '</p>'
        . '</div>',
      '#cache' => ['contexts' => ['languages:language_interface']],
    ];
  }

}
