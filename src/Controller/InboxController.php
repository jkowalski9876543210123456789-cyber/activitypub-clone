<?php

namespace Drupal\activitypub\Controller;

use Drupal\activitypub\Entity\ActivitypubActorInterface;
use Drupal\activitypub\Services\ActivityPubUtility;
use Drupal\Core\Controller\ControllerBase;
use Laminas\Diactoros\Response\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class InboxController extends ControllerBase {

  /**
   * Inbox controller.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   * @param \Drupal\activitypub\Entity\ActivitypubActorInterface $activitypub_actor
   *
   * @return \Laminas\Diactoros\Response\JsonResponse $response
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function inbox(Request $request, ActivitypubActorInterface $activitypub_actor) {

    $user = $activitypub_actor->getOwner();

    // Not using the inbox yet as we don't have headers in right now.
    $payload = json_decode((string)$request->getContent(), true);

    if (isset($payload['object']['type'])) {
      $type = $payload['object']['type'];

      /** @var \Drupal\activitypub\Entity\Storage\ActivityPubActivityStorage $storage */
      $storage = $this->entityTypeManager()->getStorage('activitypub_activity');
      $values = [
        'uid' => $user->id(),
        'type' => $type,
      ];
      $activity = $storage->create($values);
      $activity->save();
    }

    return new JsonResponse(NULL, 202);
  }

}
