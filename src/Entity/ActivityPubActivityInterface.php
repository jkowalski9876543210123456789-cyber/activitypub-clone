<?php

namespace Drupal\activitypub\Entity;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\user\EntityOwnerInterface;

/**
 * Provides an interface defining an activitypub activity entity type.
 */
interface ActivityPubActivityInterface extends ContentEntityInterface, EntityOwnerInterface {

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

}
