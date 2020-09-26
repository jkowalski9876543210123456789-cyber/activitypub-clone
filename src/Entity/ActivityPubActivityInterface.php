<?php

namespace Drupal\activitypub\Entity;

use Drupal\activitypub\Services\Object\ObjectPluginManager;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\user\EntityOwnerInterface;

/**
 * Provides an interface defining an activitypub activity entity type.
 */
interface ActivityPubActivityInterface extends ContentEntityInterface, EntityOwnerInterface {

  const FOLLOWERS = 'followers';
  const FOLLOWING = 'following';

  /**
   * Returns whether the activity is enabled or not.
   *
   * @return boolean
   */
  public function isEnabled();

  /**
   * Returns the Activity type.
   *
   * @return string
   */
  public function getType();

  /**
   * Returns the Activity actor.
   *
   * @return string
   */
  public function getActor();

  /**
   * Returns the Activity target.
   *
   * @return string
   */
  public function getTarget();

  /**
   * Returns the target Entity Type.
   *
   * @return string
   */
  public function getTargetEntityTypeId();

  /**
   * Return the target entity id.
   *
   * @return integer
   */
  public function getTargetEntityId();

  /**
   * Generate the activity.
   *
   * @param \Drupal\activitypub\Entity\ActivityPubObjectMappingInterface $activityPubMapping
   * @param \Drupal\activitypub\Services\Object\ObjectPluginManager $objectPluginManager
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *
   * @return array
   */
  public function generateActivity(ActivityPubObjectMappingInterface $activityPubMapping, ObjectPluginManager $objectPluginManager, EntityInterface $entity);

}
