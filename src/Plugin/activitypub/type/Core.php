<?php

namespace Drupal\activitypub\Plugin\activitypub\type;

use Drupal\activitypub\Entity\ActivityPubActivityInterface;
use Drupal\activitypub\Entity\ActivityPubTypeInterface;
use Drupal\activitypub\Services\Type\TypePluginBase;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Entity\EntityInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * The ActivityPub core plugin.
 *
 * @ActivityPubType(
 *   id = "activitypub_core",
 *   label = @Translation("Core functionality")
 * )
 */
class Core extends TypePluginBase {

  /**
   * {@inheritdoc}
   */
  public function isExposed() {
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function onActivityOutboxPreSave(ActivityPubActivityInterface $activity, EntityInterface $entity, ActivityPubTypeInterface $activityPubType, &$doSave) {
    if (method_exists($entity, 'isPublished') && !$entity->isPublished()) {
      $doSave = FALSE;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function onActivityInboxPreSave(ActivityPubActivityInterface $activity, &$doSave) {

    // Check if we have an existing activity. Properties to match on: Type,
    // actor and external id.
    $conditions = [
      'type' => $activity->getType(),
      'actor' => $activity->getActor(),
      'external_id' => $activity->getExternalId(),
    ];
    if ($this->entityTypeManager->getStorage('activitypub_activity')->getActivityCount($conditions) > 0) {
      $doSave = FALSE;
      return;
    }

    // Types like Announce, Like, Follow will populate reference to local
    // content or users. There might be others, but we can add those later.
    if (in_array($activity->getType(), ["Like", "Announce", "Follow"])) {
      if ($entity = $this->getEntityFromUrl($activity->getObject())) {
        $activity->set('entity_id', $entity->id());
        $activity->set('entity_type_id', $entity->getEntityTypeId());
      }
    }
  }

}