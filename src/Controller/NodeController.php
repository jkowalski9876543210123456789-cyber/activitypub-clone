<?php

namespace Drupal\activitypub\Controller;

use Drupal\activitypub\Services\ActivityPubProcessClientInterface;
use Drupal\node\NodeInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

class NodeController extends BaseController {

  /**
   * Node self routing callback with activity+json accept header.
   *
   * @param \Drupal\node\NodeInterface $node
   *
   * @return \Drupal\Core\Cache\CacheableJsonResponse|\Symfony\Component\HttpFoundation\JsonResponse
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function json(NodeInterface $node) {
    /** @var \Drupal\activitypub\Entity\Storage\ActivityPubActorStorageInterface $actorStorage */
    $actorStorage = $this->entityTypeManager()->getStorage('activitypub_actor');
    $actor = $actorStorage->loadActorByEntityIdAndType($node->getOwnerId(), 'person');

    /** @var \Drupal\activitypub\Entity\Storage\ActivityPubActivityStorageInterface $activityStorage */
    /** @var \Drupal\activitypub\Entity\ActivityPubActivityInterface $activity */
    $activity = NULL;
    $activityStorage = $this->entityTypeManager()->getStorage('activitypub_activity');
    $activities = $activityStorage->loadByProperties(['entity_type_id' => 'node', 'entity_id' => $node->id(), 'collection' => 'outbox']);
    if (!empty($activities)) {
      $activity = array_shift($activities);
    }

    if ($actor && $activity) {
      $build = $activity->buildActivity();
      if (is_array($build['object'])) {
        $output = $build['object'];
      }
      else {
        $output = $build;
      }
      $output['@context'] = ActivityPubProcessClientInterface::STREAMS_CONTEXT;
      $response = new JsonResponse($output, 200);
      $response->headers->set('Content-Type', 'application/activity+json');
      return $response;
    }
    else {
      return new JsonResponse(NULL, 404);
    }
  }


}
