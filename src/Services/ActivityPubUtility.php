<?php

namespace Drupal\activitypub\Services;

use Drupal\activitypub\Entity\ActivitypubActorInterface;
use Symfony\Component\HttpFoundation\RequestStack;

trait ActivityPubUtility {

  public function getActivityPubName(ActivitypubActorInterface $actor, RequestStack $requestStack) {
    return $actor->getName() . '@' . $requestStack->getCurrentRequest()->getHost();
  }

}
