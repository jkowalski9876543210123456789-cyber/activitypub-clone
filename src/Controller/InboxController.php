<?php

namespace Drupal\activitypub\Controller;

use Drupal\activitypub\Entity\ActivitypubActorInterface;
use Drupal\Core\Controller\ControllerBase;

class InboxController extends ControllerBase {

  /**
   * Inbox controller.
   *
   * @param \Drupal\activitypub\Entity\ActivitypubActorInterface $activitypub_actor
   *
   * @return array $build
   */
  public function inbox(ActivitypubActorInterface $activitypub_actor) {
    return ['#markup' => $activitypub_actor->getName()];
  }

}
