<?php

namespace Drupal\activitypub\Services;

interface ActivityPubOutboxClientInterface {

  /**
   * Handles the Outbox queue.
   */
  public function handleQueue();

}
