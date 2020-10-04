<?php

namespace Drupal\activitypub\Services;

use Drupal\activitypub\Entity\ActivityPubActivityInterface;

interface ActivityPubOutboxClientInterface {

  const STREAMS_CONTEXT = 'https://www.w3.org/ns/activitystreams';
  const PUBLIC = 'https://www.w3.org/ns/activitystreams#Public';

  /**
   * Handles the Outbox queue.
   *
   * @param bool $send
   *   Whether to send to inboxes.
   * @param bool $remove_queue_item
   *   Whether to remove the queue item.
   * @param bool $debug
   *   Whether to view debug statements, useful when using Drush.
   */
  public function handleOutboxQueue($send = TRUE, $remove_queue_item = TRUE, $debug = FALSE);

  /**
   * Generates a queue item.
   *
   * @param \Drupal\activitypub\Entity\ActivityPubActivityInterface $activityPubActivity
   */
  public function createQueueItem(ActivityPubActivityInterface $activityPubActivity);

}
