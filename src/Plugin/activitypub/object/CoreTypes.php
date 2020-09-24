<?php

namespace Drupal\activitypub\Plugin\activitypub\object;

use Drupal\activitypub\Services\Object\ObjectPluginBase;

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
      'Article', 'Audio', 'Document', 'Event', 'Image', 'Mention', 'Note',
      'Page', 'Place', 'Profile', 'Relationship', 'Tombstone', 'Video'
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
    ];
  }


}
