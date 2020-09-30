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
      'Accept', 'Delete',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function onActivitySave(ActivityPubActivityInterface $activity) {
    if ($activity->getType() == 'Follow') {

      $values = [
        'uid' => $activity->getOwnerId(),
        'collection' => 'outbox',
        'config_id' => 'accept',
        'type' => 'Accept',
        'actor' => $activity->get('actor'),
        'target' => $activity->get('object'),
        'status' => 0,
      ];

      /** @var \Drupal\activitypub\Entity\ActivityPubActivityInterface $outboxActivity */
      $outboxActivity = $this->entityTypeManager->getStorage('activitypub_activity')->create($values);
      $outboxActivity->save();
      $this->activityPubOutboxClient->createQueueItem($outboxActivity);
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
          'actor' => $activity->getTarget(),
          'object' => $activity->getActor(),
        ]
      ];
      $type = Type::create($attributes);
      $return = $type->toArray();
    }

    return $return;
  }

}
