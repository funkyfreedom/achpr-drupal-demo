<?php

namespace Drupal\achpr_site\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\node\NodeInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Two small write endpoints JSON:API does not offer.
 *
 * JSON:API creates and edits records, but cannot add a translation, and its
 * moderation change applies to one language. The robot adds translations here
 * (as drafts, through the same workflow), and the approver, or a stand-in in
 * tests, moves every language of a record to a new state in one call. Each call
 * goes through Drupal's own access and workflow checks.
 */
class ApiController extends ControllerBase {

  public function translate(NodeInterface $node, string $langcode, Request $request) {
    $data = json_decode($request->getContent(), TRUE) ?: [];
    if (!\Drupal::languageManager()->getLanguage($langcode)) {
      return new JsonResponse(['error' => "Unknown language $langcode"], 400);
    }
    if (empty($data['title']) || empty($data['body'])) {
      return new JsonResponse(['error' => 'title and body are required'], 400);
    }
    $node = $this->latest($node);
    if (!$node->access('update')) {
      return new JsonResponse(['error' => 'Not allowed to edit this record'], 403);
    }
    $t = $node->hasTranslation($langcode) ? $node->getTranslation($langcode) : $node->addTranslation($langcode, $node->toArray());
    $t->setTitle(mb_substr($data['title'], 0, 255));
    $t->set('field_body', ['value' => $data['body'], 'format' => 'document_html']);
    if ($t->hasField('field_translation_kind')) {
      $t->set('field_translation_kind', $data['kind'] ?? 'machine');
    }
    if ($t->hasField('field_translation_note')) {
      $t->set('field_translation_note', $data['note'] ?? '');
    }
    $t->set('moderation_state', $data['state'] ?? 'needs_review');
    $t->set('content_translation_source', $node->getUntranslated()->language()->getId());
    $t->setRevisionLogMessage('Translation added by ' . $this->currentUser()->getAccountName());
    $violations = $t->validate();
    if (count($violations)) {
      return new JsonResponse(['error' => (string) $violations->get(0)->getMessage()], 422);
    }
    $t->save();
    return new JsonResponse(['nid' => (int) $node->id(), 'langcode' => $langcode, 'state' => $t->get('moderation_state')->value], 201);
  }

  public function moderate(NodeInterface $node, Request $request) {
    $state = (json_decode($request->getContent(), TRUE) ?: [])['state'] ?? '';
    $node = $this->latest($node);
    $done = [];
    foreach (array_keys($node->getTranslationLanguages()) as $lc) {
      $t = $node->getTranslation($lc);
      $t->set('moderation_state', $state);
      $violations = $t->validate();
      if (count($violations)) {
        return new JsonResponse(['error' => (string) $violations->get(0)->getMessage(), 'language' => $lc], 403);
      }
      $t->setRevisionLogMessage("Moved to $state by " . $this->currentUser()->getAccountName());
      $t->save();
      $node = $this->latest($node);
      $done[] = $lc;
    }
    return new JsonResponse(['nid' => (int) $node->id(), 'state' => $state, 'languages' => $done]);
  }

  /** The newest revision, which may be a draft newer than the published one. */
  protected function latest(NodeInterface $node): NodeInterface {
    $storage = $this->entityTypeManager()->getStorage('node');
    $vid = $storage->getLatestRevisionId($node->id());
    return $vid ? $storage->loadRevision($vid) : $node;
  }

}
