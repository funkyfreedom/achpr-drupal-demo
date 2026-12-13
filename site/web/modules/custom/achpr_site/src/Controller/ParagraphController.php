<?php

namespace Drupal\achpr_site\Controller;

use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Controller\ControllerBase;
use Drupal\node\NodeInterface;

/**
 * Returns one paragraph of a decision or one article of an instrument, for the preview popup.
 */
class ParagraphController extends ControllerBase {

  public function show(NodeInterface $node, string $pid) {
    $node = \Drupal::service('entity.repository')->getTranslationFromContext($node);
    $html = $node->hasField('field_body') ? (string) $node->get('field_body')->value : '';
    $text = '';
    if ($html !== '') {
      $dom = new \DOMDocument();
      libxml_use_internal_errors(TRUE);
      $html = preg_replace('#</(h[1-6]|p|li|span)>#i', '</$1> ', $html);
      $dom->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>');
      libxml_clear_errors();
      $el = $dom->getElementById($pid);
      if ($el) {
        $text = trim(preg_replace('/\s+/u', ' ', $el->textContent));
      }
    }
    $data = [
      'title' => $node->label(),
      'url' => $node->toUrl()->setOption('fragment', $pid)->toString(),
      'paragraph' => $pid,
      'text' => $text,
      'found' => $text !== '',
    ];
    $response = new CacheableJsonResponse($data, $text === '' ? 404 : 200);
    $response->addCacheableDependency(CacheableMetadata::createFromObject($node)->addCacheContexts(['languages:language_content']));
    return $response;
  }

}
