<?php

namespace Drupal\activitypub\Controller;

use Drupal\activitypub\Services\ActivityPubUtility;
use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Controller\ControllerBase;
use Drupal\user\UserInterface;

class ActivityStreamController extends ControllerBase {

  use ActivityPubUtility;

  public function stream(UserInterface $user) {

    /** @var \Drupal\activitypub\Entity\Storage\ActivityPubActorStorageInterface $storage */
    $storage = $this->entityTypeManager()->getStorage('activitypub_actor');
    /** @var \Drupal\activitypub\Entity\ActivityPubActorInterface $actor */
    $actor = $storage->loadActorByEntityIdAndType($user->id(), 'person');

    $data = [
      'type' => 'Person',
      '@context' => 'https://www.w3.org/ns/activitystreams',
      'name' => $user->getAccountName(),
      'preferredUsername' => $user->getAccountName(),
      'id' => $this->getActivityPubURL($actor, \Drupal::requestStack()),
    ];
    $response = new CacheableJsonResponse($data);
    $response->headers->set('Content-Type', 'application/activity+json; charset=utf-8');
    return $response;
  }

}
