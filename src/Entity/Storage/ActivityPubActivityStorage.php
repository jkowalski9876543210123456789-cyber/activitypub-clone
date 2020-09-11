<?php

namespace Drupal\activitypub\Entity\Storage;

use Drupal\Core\Entity\Sql\SqlContentEntityStorage;

/**
 * Storage class for ActivityPub activities.
 */
class ActivityPubActivityStorage extends SqlContentEntityStorage implements ActivityPubActivityStorageInterface {

  /**
   * {@inheritdoc}
   */
  public function getActivityCount($conditions = []) {
    $query = $this->database->select($this->getBaseTable(), 't');
    $query->fields('t', ['id']);
    foreach ($conditions as $key => $value) {
      $query->condition($key, $value);
    }
    return $query->countQuery()->execute()->fetchField();
  }

}
