<?php

namespace Drupal\activitypub\Services;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;

interface ActivityPubFormAlterInterface {

  /**
   * Adds the ActivityPub setting form element.
   *
   * @param array $form
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   * @param \Drupal\Core\Entity\EntityInterface $entity
   * @param $type
   */
  public function addActivityPubFormElement(array &$form, FormStateInterface $form_state, EntityInterface $entity, $type);

}
