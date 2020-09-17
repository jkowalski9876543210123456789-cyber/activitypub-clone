<?php

namespace Drupal\activitypub\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\activitypub\ActivityPubObjectMappingInterface;

/**
 * Defines the activitypub object mapping entity type.
 *
 * @ConfigEntityType(
 *   id = "activitypub_object_mapping",
 *   label = @Translation("ActivityPub object mapping"),
 *   label_collection = @Translation("ActivityPub Object mappings"),
 *   label_singular = @Translation("ActivityPub object mapping"),
 *   label_plural = @Translation("ActivityPub object mappings"),
 *   label_count = @PluralTranslation(
 *     singular = "@count ActivityPub object mapping",
 *     plural = "@count ActivityPub object mappings",
 *   ),
 *   handlers = {
 *     "list_builder" = "Drupal\activitypub\ActivityPubObjectMappingListBuilder",
 *     "form" = {
 *       "add" = "Drupal\activitypub\Form\ActivityPubObjectMappingForm",
 *       "edit" = "Drupal\activitypub\Form\ActivityPubObjectMappingForm",
 *       "delete" = "Drupal\Core\Entity\EntityDeleteForm"
 *     }
 *   },
 *   config_prefix = "activitypub_object_mapping",
 *   admin_permission = "administer activitypub object mapping",
 *   links = {
 *     "collection" = "/admin/structure/activitypub-object-mapping",
 *     "add-form" = "/admin/structure/activitypub-object-mapping/add",
 *     "edit-form" = "/admin/structure/activitypub-object-mapping/{activitypub_object_mapping}",
 *     "delete-form" = "/admin/structure/activitypub-object-mapping/{activitypub_object_mapping}/delete"
 *   },
 *   entity_keys = {
 *     "id" = "id",
 *     "label" = "label",
 *     "uuid" = "uuid"
 *   },
 *   config_export = {
 *     "id",
 *     "label",
 *     "object"
 *   }
 * )
 */
class ActivityPubObjectMapping extends ConfigEntityBase implements ActivityPubObjectMappingInterface {

  /**
   * The ID.
   *
   * @var string
   */
  protected $id;

  /**
   * The label.
   *
   * @var string
   */
  protected $label;

  /**
   * The status.
   *
   * @var bool
   */
  protected $status;

  /**
   * The ActivityPub object.
   *
   * @var string
   */
  protected $object;

  /**
   * {@inheritdoc}
   */
  public function getActivityPubObject() {
    return $this->object;
  }


}
