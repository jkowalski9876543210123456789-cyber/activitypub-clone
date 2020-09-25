<?php

namespace Drupal\activitypub\Form;

use Drupal\activitypub\Services\Object\ObjectPluginManager;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * ActivityPub Object Mapping form.
 *
 * @property \Drupal\activitypub\Entity\ActivityPubObjectMappingInterface $entity
 */
class ActivityPubObjectMappingForm extends EntityForm {

  /**
   * The plugin manager for ActivityPub objects.
   *
   * @var \Drupal\activitypub\Services\Object\ObjectPluginManager
   */
  protected $objectPluginManager;

  /**
   * The entity field manager.
   *
   * @var \Drupal\Core\Entity\EntityFieldManagerInterface
   */
  protected $entityFieldManager;

  /**
   * Constructs an ActivitypubObjectMappingForm object.
   *
   * @param \Drupal\activitypub\Services\Object\ObjectPluginManager $widget_plugin_manager
   * @param \Drupal\Core\Entity\EntityFieldManagerInterface $entity_field_manager
   */
  public function __construct(ObjectPluginManager $widget_plugin_manager, EntityFieldManagerInterface $entity_field_manager) {
    $this->objectPluginManager = $widget_plugin_manager;
    $this->entityFieldManager = $entity_field_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('plugin.manager.activitypub.object'),
      $container->get('entity_field.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getBaseFormId() {
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state) {

    $form = parent::form($form, $form_state);

    $form['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Label'),
      '#maxlength' => 255,
      '#default_value' => $this->entity->label(),
      '#description' => $this->t('Label for the ActivityPub object mapping.'),
      '#required' => TRUE,
    ];

    $form['id'] = [
      '#type' => 'machine_name',
      '#default_value' => $this->entity->id(),
      '#machine_name' => [
        'exists' => '\Drupal\activitypub\Entity\ActivitypubObjectMapping::load',
      ],
      '#disabled' => !$this->entity->isNew(),
    ];

    $form['status'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enabled'),
      '#default_value' => $this->entity->status(),
    ];

    $form['target_entity_type_id'] = [
      '#type' => 'value',
      '#value' => 'node',
    ];

    $form['target_bundle'] = [
      '#type' => 'select',
      '#title' => $this->t('Content type'),
      '#options' => ['' => $this->t('- Select -')] + node_type_get_names(),
      '#default_value' => $this->entity->getTargetBundle(),
      '#ajax' => [
        'trigger_as' => ['name' => 'mapping_configure'],
        'callback' => '::buildAjaxMappingForm',
        'wrapper' => 'field-mapping-config-form',
        'method' => 'replace',
        'effect' => 'fade',
      ],
    ];

    $activitypub_activity_options = ['' => $this->t('- Select -')];
    $activitypub_object_options = ['' => $this->t('- Select -')];
    foreach ($this->objectPluginManager->getDefinitions() as $id => $definition) {
      /** @var \Drupal\activitypub\Services\Object\ObjectPluginInterface $object */
      $object = $this->objectPluginManager->createInstance($id);

      foreach ($object->getActivities() as $a) {
        $activitypub_activity_options[$a] = $a;
      }

      foreach ($object->getObjects() as $o) {
        $option_id = $id . '::' . $o;
        $activitypub_object_options[$option_id] = $o;
      }
    }

    $form['activity'] = [
      '#type' => 'select',
      '#title' => $this->t('ActivityPub activity'),
      '#default_value' => $this->entity->getActivityPubActivity(),
      '#options' => $activitypub_activity_options,
    ];

    $form['object'] = [
      '#type' => 'select',
      '#title' => $this->t('ActivityPub object'),
      '#default_value' => $this->entity->getActivityPubObject(),
      '#options' => $activitypub_object_options,
      '#ajax' => [
        'trigger_as' => ['name' => 'mapping_configure'],
        'callback' => '::buildAjaxMappingForm',
        'wrapper' => 'field-mapping-config-form',
        'method' => 'replace',
        'effect' => 'fade',
      ],
    ];

    $form['field_mapping'] = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#attributes' => [
        'id' => 'field-mapping-config-form',
      ],
    ];

    $form['mapping_configure_button'] = [
      '#type' => 'submit',
      '#name' => 'mapping_configure',
      '#value' => $this->t('Configure mapping'),
      '#limit_validation_errors' => [['field_mapping']],
      '#submit' => ['::submitAjaxMappingForm'],
      '#ajax' => [
        'callback' => '::buildAjaxMappingForm',
        'wrapper' => 'field-mapping-config-form',
      ],
      '#attributes' => ['class' => ['js-hide']],
    ];

    $bundle = $form_state->getValue('target_bundle') ?: $this->entity->getTargetBundle();
    $object = $form_state->getValue('object') ?: $this->entity->getActivityPubObject();

    if (!empty($bundle) && !empty($object)) {

      $default_mapping = [];
      $default_value = $form_state->getValue('field_mapping') ?: $this->entity->getFieldMapping();
      foreach ($default_value as $v) {
        $default_mapping[$v['property']] = $v['field_name'];
      }

      // Get bundle fields.
      $bundle_fields = ['' => $this->t('- Select -')];
      $field_definitions = $this->entityFieldManager->getFieldDefinitions('node', $bundle);
      foreach ($field_definitions as $field_definition) {
        $bundle_fields[$field_definition->getFieldStorageDefinition()->getName()] = $field_definition->getName();
      }

      // Get ActivityPub properties.
      list($id, $o) = explode('::', $object);
      /** @var \Drupal\activitypub\Services\Object\ObjectPluginInterface $object */
      $object = $this->objectPluginManager->createInstance($id);
      $properties = $object->getProperties($o);

      foreach ($properties as $property) {
        $form['field_mapping'][] = [
          'property' => [
            '#type' => 'value',
            '#value' => $property,
          ],
          'field_name' => [
            '#type' => 'select',
            '#title' => $this->t('Property: @property', ['@property' => $property]),
            '#options' => $bundle_fields,
            '#default_value' => isset($default_mapping[$property]) ? $default_mapping[$property] : '',
          ],
        ];
      }

    }


    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    $result = parent::save($form, $form_state);
    $message_args = ['%label' => $this->entity->label()];
    $message = $result == SAVED_NEW
      ? $this->t('Created new ActivityPub object mapping %label.', $message_args)
      : $this->t('Updated ActivityPub object mapping %label.', $message_args);
    $this->messenger()->addStatus($message);
    $form_state->setRedirectUrl($this->entity->toUrl('collection'));
    return $result;
  }

  /**
   * Handles form submissions for the field mapping subform.
   *
   * @param $form
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   */
  public function submitAjaxMappingForm($form, FormStateInterface $form_state) {
    $form_state->setRebuild();
  }

  /**
   * Handles changes to the selected bundle.
   *
   * @param array $form
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *
   * @return mixed
   */
  public function buildAjaxMappingForm(array $form, FormStateInterface $form_state) {
    return $form['field_mapping'];
  }

}
