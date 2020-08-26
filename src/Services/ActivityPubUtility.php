<?php

namespace Drupal\activitypub\Services;

use Drupal\activitypub\Entity\ActivitypubActorInterface;
use Symfony\Component\HttpFoundation\RequestStack;

trait ActivityPubUtility {

  /**
   * Returns the ActivityPub name based on the Actor.
   *
   * @param \Drupal\activitypub\Entity\ActivityPubActorInterface $actor
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *
   * @return string
   */
  public function getActivityPubName(ActivityPubActorInterface $actor, RequestStack $requestStack) {
    return $actor->getName() . '@' . $requestStack->getCurrentRequest()->getHost();
  }

}
