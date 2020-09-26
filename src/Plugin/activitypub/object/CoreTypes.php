<?php

namespace Drupal\activitypub\Plugin\activitypub\object;

use ActivityPhp\Type;
use Drupal\activitypub\Entity\ActivityPubActivityInterface;
use Drupal\activitypub\Entity\ActivityPubObjectMappingInterface;
use Drupal\activitypub\Services\Object\ObjectPluginBase;
use Drupal\Core\Entity\EntityInterface;

/**
 * The ActivityPub core types.
 *
 * @ActivityPubObject(
 *   id = "activitypub_core_types",
 *   label = @Translation("ActivityPub core types")
 * )
 */
class CoreTypes extends ObjectPluginBase {

  /**
   * {@inheritdoc}
   */
  public function getObjects() {
    return [
      'Article', 'Note',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getProperties($object) {
    return [
      'published',
      'content',
      'inReplyTo',
      'attachment',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function generate(ActivityPubActivityInterface $activity, ActivityPubObjectMappingInterface $objectMapping, EntityInterface $entity) {
    $attributes = [
      'type' => $objectMapping->getActivityPubObject(),
      'id' => $entity->toUrl('canonical', ['absolute' => TRUE])->toString(),
    ];

    foreach ($objectMapping->getFieldMapping() as $mapping) {
      if (!empty($mapping['field_name'])) {
        if ($entity->hasField($mapping['field_name']) && ($value = $entity->get($mapping['field_name'])->getValue())) {
          if ($v = $this->getValue($mapping['property'], $value)) {
            $attributes[$mapping['property']] = $v;
          }
        }
      }
    }

    $type = Type::create($attributes);
    $activity = Type::create(['type' => $objectMapping->getActivityPubActivity(), 'object' => $type->toArray()]);
    return $activity->toArray();
  }

}
