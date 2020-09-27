<?php

namespace Drupal\activitypub\Services;

use Drupal\activitypub\Entity\ActivityPubActivityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

class ActivityPubOutboxClient implements ActivityPubOutboxClientInterface {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * ActivityPubOutboxClient constructor
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public function handleOutboxQueue() {
    $end = time() + 15;
    $remove_queue_item = TRUE;
    while (time() < $end && ($item = \Drupal::queue(ACTIVITYPUB_OUTBOX_QUEUE)->claimItem())) {
      $data = $item->data;

      if (!empty($data['activity'])) {

        try {
          /** @var \Drupal\activitypub\Entity\ActivityPubActivityInterface $activity */
          $activity = $this->entityTypeManager->getStorage('activitypub_activity')->load($data['activity']);
          $activity->set('sent', TRUE);
          $activity->save();
        }
        catch (\Exception $e) {
          \Drupal::logger('activitypub')->notice('Error sending activity @id: @message', ['@message' => $e->getMessage(), '@source' => $sourceURL, '@target' => $targetURL]);
        }
      }

      // Remove the queue item.
      if ($remove_queue_item) {
        \Drupal::queue(ACTIVITYPUB_OUTBOX_QUEUE)->deleteItem($item);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function createQueueItem(ActivityPubActivityInterface $activityPubActivity) {

    $data = [
      'activity' => $activityPubActivity->id(),
    ];

    try {
      \Drupal::queue(ACTIVITYPUB_OUTBOX_QUEUE)->createItem($data);
    }
    catch (\Exception $e) {
      \Drupal::logger('activitypub')->notice('Error creating queue item: @message', ['@message' => $e->getMessage()]);
    }
  }

}
