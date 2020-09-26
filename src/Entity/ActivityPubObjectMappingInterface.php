<?php

namespace Drupal\activitypub\Entity;

use Drupal\Core\Config\Entity\ConfigEntityInterface;

/**
 * Provides an interface defining an activitypub object mapping entity type.
 */
interface ActivityPubObjectMappingInterface extends ConfigEntityInterface {

  /**
   * Returns the ActivityPub activity.
   *
   * @return string
   */
  public function getActivityPubActivity();

  /**
   * Returns the ActivityPub plugin and object.
   *
   * @return string
   */
  public function getPluginAndObject();

  /**
   * Returns the Plugin.
   *
   * @return string
   */
  public function getActivityPubPlugin();

  /**
   * Returns the ActivityPub object.
   *
   * @return string
   */
  public function getActivityPubObject();

  /**
   * Returns the entity type id.
   *
   * @return string
   */
  public function getTargetEntityTypeId();

  /**
   * Returns the bundle.
   *
   * @return string
   */
  public function getTargetBundle();

  /**
   * Returns the field mappings.
   *
   * @return array
   */
  public function getFieldMapping();

}
