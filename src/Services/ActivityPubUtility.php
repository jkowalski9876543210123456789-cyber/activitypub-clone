<?php

namespace Drupal\activitypub\Services;

use ActivityPhp\Server;
use Drupal\activitypub\Entity\ActivityPubActorInterface;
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

  /**
   * Returns the ActivityPub URL based on the Actor.
   *
   * @param \Drupal\activitypub\Entity\ActivityPubActorInterface $actor
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *
   * @return string
   */
  public function getActivityPubURL(ActivityPubActorInterface $actor, RequestStack $requestStack) {
    return $requestStack->getCurrentRequest()->getSchemeAndHttpHost() . '/' . $actor->getName();
  }

  /**
   * Get the ActivityPub server.
   *
   * @param array $config
   *   Configuration parameters for the ActivityPhp server.
   *
   * @return \ActivityPhp\Server
   */
  public function getServer(array $config = []) {
    $config += ['cache' => ['enabled' => FALSE]];
    return new Server($config);
  }

}
