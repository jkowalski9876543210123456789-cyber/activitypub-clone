<?php

namespace Drupal\activitypub\Plugin\activitypub\type;

use ActivityPhp\Type;
use Drupal\activitypub\Entity\ActivityPubActivityInterface;
use Drupal\activitypub\Services\Type\TypePluginBase;
use Drupal\Core\Entity\EntityInterface;

/**
 * The ActivityPub static types.
 *
 * @ActivityPubType(
 *   id = "activitypub_static_types",
 *   label = @Translation("ActivityPub static types")
 * )
 */
class StaticTypes extends TypePluginBase {

  /**
   * {@inheritdoc}
   */
  public function isExposed() {
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function getActivities() {
    return [
      'Accept', 'Delete', 'Undo'
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function onActivitySave(ActivityPubActivityInterface $activity, $update = TRUE) {

    // Follow request.
    if ($activity->getType() == 'Follow' && !$update) {

      $values = [
        'uid' => $activity->getOwnerId(),
        'collection' => 'outbox',
        'config_id' => 'accept',
        'type' => 'Accept',
        'actor' => $activity->get('object'),
        'object' => $activity->get('actor'),
        'status' => 0,
      ];

      /** @var \Drupal\activitypub\Entity\ActivityPubActivityInterface $outboxActivity */
      $outboxActivity = $this->entityTypeManager->getStorage('activitypub_activity')->create($values);
      $outboxActivity->save();
      $this->activityPubOutboxClient->createQueueItem($outboxActivity);
    }

    // Undo request.
    if ($activity->getType() == 'Undo' && !$update) {

      $payload = json_decode($activity->getPayLoad());
      if (isset($payload->object) && isset($payload->object->type) && $payload->object->type == 'Follow') {
        $activities = $this->entityTypeManager->getStorage('activitypub_activity')->loadByProperties(['type' => 'Follow', 'actor' => $activity->getActor(), 'object' => $activity->getObject()]);
        if ($activities) {
          $deleteFollow = array_shift($activities);
          $deleteFollow->delete();
        }
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function build(ActivityPubActivityInterface $activity, EntityInterface $entity = NULL) {
    $return = [];

    if ($this->getConfiguration()['activity'] == 'Accept') {
      $attributes = [
        'id' => $this->renderUrl($activity),
        'type' => $this->getConfiguration()['activity'],
        'actor' => $activity->getActor(),
        'object' => [
          'type' => 'Follow',
          'actor' => $activity->getObject(),
          'object' => $activity->getActor(),
        ]
      ];
      $type = Type::create($attributes);
      $return = $type->toArray();
    }

    return $return;
  }

}
