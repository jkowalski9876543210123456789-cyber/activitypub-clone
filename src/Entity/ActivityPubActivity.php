<?php

namespace Drupal\activitypub\Entity;

use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\user\EntityOwnerTrait;

/**
 * Defines the ActivityPub activity entity class.
 *
 * @ContentEntityType(
 *   id = "activitypub_activity",
 *   label = @Translation("ActivityPub activity"),
 *   label_collection = @Translation("ActivityPub activities"),
 *   label_singular = @Translation("ActivityPub activity"),
 *   label_plural = @Translation("ActivityPub activities"),
 *   label_count = @PluralTranslation(
 *     singular = "@count ActivityPub activity",
 *     plural = "@count ActivityPub activities",
 *   ),
 *   persistent_cache = FALSE,
 *   handlers = {
 *     "storage" = "Drupal\activitypub\Entity\Storage\ActivityPubActivityStorage",
 *     "storage_schema" = "Drupal\activitypub\Entity\Storage\ActivityPubActivityStorageSchema",
 *   },
 *   base_table = "activitypub_activity",
 *   admin_permission = "access activitypub actor overview",
 *   entity_keys = {
 *     "id" = "id",
 *     "label" = "id",
 *     "uuid" = "uuid",
 *     "owner" = "uid"
 *   }
 * )
 */
class ActivityPubActivity extends ContentEntityBase implements ActivityPubActivityInterface {

  use EntityOwnerTrait;

  /**
   * The object plugin manager.
   *
   * @var \Drupal\activitypub\Services\Object\ObjectPluginManager
   */
  protected $objectPluginManager;

  /**
   * {@inheritdoc}
   *
   * When a new activitypub actor entity is created, set the uid entity
   * reference to the current user as the creator of the entity.
   */
  public static function preCreate(EntityStorageInterface $storage_controller, array &$values) {
    parent::preCreate($storage_controller, $values);
    $values += ['uid' => \Drupal::currentUser()->id()];
  }

  /**
   * {@inheritdoc}
   */
  public function isEnabled() {
    return (bool) $this->get('status')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function getType() {
    return $this->get('type')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function getActor() {
    return $this->get('actor')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function getTarget() {
    return $this->get('target')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function getTargetEntityTypeId() {
    return $this->get('entity_type_id')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function getTargetEntityId() {
    return $this->get('entity_id')->value;
  }

  /**
   * Returns the object plugin manager.
   *
   * @return \Drupal\activitypub\Services\Object\ObjectPluginManager
   */
  protected function getObjectPluginManager() {
    return \Drupal::service('plugin.manager.activitypub.object');
  }

  /**
   * {@inheritdoc}
   */
  public function generateActivity() {

    if (!isset($this->objectPluginManager)) {
      $this->objectPluginManager = $this->getObjectPluginManager();
    }

    /** @var \Drupal\activitypub\Entity\ActivityPubObjectMappingInterface $activityPubObjectMapping */
    $activityPubObjectMapping = $this->entityTypeManager()->getStorage('activitypub_object_mapping')->load($this->getType());
    $entity = $this->entityTypeManager()->getStorage($this->getTargetEntityTypeId())->load($this->getTargetEntityId());

    /** @var \Drupal\activitypub\Services\Object\ObjectPluginInterface $object */
    $object = $this->objectPluginManager->createInstance($activityPubObjectMapping->getActivityPubPlugin());
    return $object->generate($this, $activityPubObjectMapping, $entity);
  }

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type) {
    $fields = parent::baseFieldDefinitions($entity_type);
    $fields += static::ownerBaseFieldDefinitions($entity_type);

    $fields['collection'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Collection'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 40);

    $fields['type'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Type'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 255);

    $fields['actor'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Actor'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 255);

    $fields['target'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Target'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 255);

    $fields['object'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Object'))
      ->setSetting('max_length', 255);

    $fields['entity_type_id'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Entity Type'))
      ->setSetting('max_length', 255);

    $fields['entity_id'] = BaseFieldDefinition::create('integer')
      ->setLabel(t('Entity ID'));

    $fields['sent'] = BaseFieldDefinition::create('boolean')
      ->setLabel(new TranslatableMarkup('Sent'))
      ->setDefaultValue(FALSE);

    $fields['status'] = BaseFieldDefinition::create('boolean')
      ->setLabel(new TranslatableMarkup('Status'))
      ->setDefaultValue(TRUE);

    return $fields;
  }

}
