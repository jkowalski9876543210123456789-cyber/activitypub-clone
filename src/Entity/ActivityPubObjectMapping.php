<?php

namespace Drupal\activitypub\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;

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
 *     "list_builder" = "Drupal\activitypub\Entity\ActivityPubObjectMappingListBuilder",
 *     "form" = {
 *       "add" = "Drupal\activitypub\Form\ActivityPubObjectMappingForm",
 *       "edit" = "Drupal\activitypub\Form\ActivityPubObjectMappingForm",
 *       "delete" = "Drupal\Core\Entity\EntityDeleteForm"
 *     }
 *   },
 *   config_prefix = "activitypub_object_mapping",
 *   admin_permission = "administer activitypub object mapping",
 *   links = {
 *     "collection" = "/admin/config/services/activitypub/activitypub-object-mapping",
 *     "add-form" = "/admin/config/services/activitypub/activitypub-object-mapping/add",
 *     "edit-form" = "/admin/config/services/activitypub/activitypub-object-mapping/{activitypub_object_mapping}",
 *     "delete-form" = "/admin/config/services/activitypub/activitypub-object-mapping/{activitypub_object_mapping}/delete"
 *   },
 *   entity_keys = {
 *     "id" = "id",
 *     "label" = "label",
 *     "uuid" = "uuid"
 *   },
 *   config_export = {
 *     "id",
 *     "label",
 *     "activity",
 *     "object",
 *     "target_entity_type_id",
 *     "target_bundle",
 *     "field_mapping"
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
   * The entity type id.
   *
   * @var string
   */
  protected $target_entity_type_id;

  /**
   * The bundle.
   *
   * @var string
   */
  protected $target_bundle;

  /**
   * The ActivityPub activity.
   *
   * @var string
   */
  protected $activity;

  /**
   * The ActivityPub object.
   *
   * @var string
   */
  protected $object;

  /**
   * The field mappings.
   *
   * @var array
   */
  protected $field_mapping = [];

  /**
   * {@inheritdoc}
   */
  public function getActivityPubActivity() {
    return $this->activity;
  }

  /**
   * {@inheritdoc}
   */
  public function getPluginAndObject() {
    return $this->object;
  }

  /**
   * {@inheritdoc}
   */
  public function getActivityPubPlugin() {
    $ex = explode('::', $this->object);
    return $ex[0];
  }

  /**
   * {@inheritdoc}
   */
  public function getActivityPubObject() {
    $ex = explode('::', $this->object);
    return $ex[1];
  }

  /**
   * {@inheritdoc}
   */
  public function getTargetEntityTypeId() {
    return $this->target_entity_type_id;
  }

  /**
   * {@inheritdoc}
   */
  public function getTargetBundle() {
    return $this->target_bundle;
  }

  /**
   * {@inheritdoc}
   */
  public function getFieldMapping() {
    return $this->field_mapping;
  }

}
