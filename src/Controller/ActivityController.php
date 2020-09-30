<?php

namespace Drupal\activitypub\Controller;

use Drupal\activitypub\Entity\ActivityPubActivityInterface;
use Drupal\Core\Controller\ControllerBase;

class ActivityController extends ControllerBase {

  public function view(ActivityPubActivityInterface $activitypub_activity) {
    return [
      '#markup' => 'Activity ' . $activitypub_activity->id(),
    ];
  }

}
