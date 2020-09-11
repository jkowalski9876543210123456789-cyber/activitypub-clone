<?php

namespace Drupal\activitypub\Entity;

use Drupal\Core\Entity\ContentEntityInterface;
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

}
