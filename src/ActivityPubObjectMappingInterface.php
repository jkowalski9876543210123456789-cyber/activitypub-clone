<?php

namespace Drupal\activitypub;

use Drupal\Core\Config\Entity\ConfigEntityInterface;

/**
 * Provides an interface defining an activitypub object mapping entity type.
 */
interface ActivityPubObjectMappingInterface extends ConfigEntityInterface {

  /**
   * Returns the ActivityPub object.
   *
   * @return mixed
   */
  public function getActivityPubObject();

}
