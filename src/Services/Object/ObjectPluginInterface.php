<?php

namespace Drupal\activitypub\Services\Object;

use Drupal\activitypub\Entity\ActivityPubActivityInterface;
use Drupal\activitypub\Entity\ActivityPubObjectMappingInterface;
use Drupal\Component\Plugin\ConfigurableInterface;
use Drupal\Component\Plugin\DependentPluginInterface;
use Drupal\Core\Entity\EntityInterface;

/**
 * Provides an interface describing the activitypub objects.
 */
interface ObjectPluginInterface extends ConfigurableInterface, DependentPluginInterface {

  /**
   * Returns the activities managed by this plugin.
   *
   * @return array
   *   A collection of objects.
   */
  public function getActivities();

  /**
   * Returns the objects managed by this plugin.
   *
   * @return array
   *   A collection of objects.
   */
  public function getObjects();

  /**
   * Returns the supported properties for an object.
   *
   * @param $object
   *
   * @return array
   *   A collection of objects.
   */
  public function getProperties($object);

  /**
   * Generate the activity.
   *
   * @param \Drupal\activitypub\Entity\ActivityPubActivityInterface $activity
   * @param \Drupal\activitypub\Entity\ActivityPubObjectMappingInterface $objectMapping
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *
   * @return array
   */
  public function generate(ActivityPubActivityInterface $activity, ActivityPubObjectMappingInterface $objectMapping, EntityInterface $entity);

}
