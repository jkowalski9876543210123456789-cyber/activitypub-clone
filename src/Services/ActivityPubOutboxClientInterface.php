<?php

namespace Drupal\activitypub\Services;

use Drupal\activitypub\Entity\ActivityPubActivityInterface;

interface ActivityPubOutboxClientInterface {

  /**
   * Handles the Outbox queue.
   */
  public function handleOutboxQueue();

  /**
   * Generates a queue item.
   *
   * @param \Drupal\activitypub\Entity\ActivityPubActivityInterface $activityPubActivity
   */
  public function createQueueItem(ActivityPubActivityInterface $activityPubActivity);

}
