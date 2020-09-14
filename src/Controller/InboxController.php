<?php

namespace Drupal\activitypub\Controller;

use ActivityPhp\Type;
use ActivityPhp\Type\Util;
use Drupal\activitypub\Entity\ActivitypubActorInterface;
use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class InboxController extends ControllerBase {

  /**
   * Inbox routing callback.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   * @param \Drupal\activitypub\Entity\ActivitypubActorInterface $activitypub_actor
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   */
  public function inbox(Request $request, ActivitypubActorInterface $activitypub_actor) {
    $status = 400;
    $user = $activitypub_actor->getOwner();

    try {
      $payload = Util::decodeJson((string)$request->getContent());

      // Cast as an ActivityStreams type
      $activity = Type::create($payload);

      /** @var \Drupal\activitypub\Entity\Storage\ActivityPubActivityStorage $storage */
      $storage = $this->entityTypeManager()->getStorage('activitypub_activity');
      $values = [
        'uid' => $user->id(),
        'type' => $activity->get('type'),
        'actor' => $activity->get('actor'),
        'target' => $activity->get('object'),
      ];
      $activity = $storage->create($values);
      $activity->save();

      $status = 201;
    }
    catch (\Exception $e) {
      $this->getLogger('activitypub')->notice('Inbox error: @message', ['@message' => $e->getMessage()]);
    }

    return new JsonResponse(NULL, $status);
  }

}
